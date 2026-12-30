<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Roblox\Catalog;
use App\Roblox\Gateway;
use App\Services\GameLookup\RobloxLookupService;
use App\Services\OrderAccessService;
use App\Services\PaymentReviewService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class HrzRobloxController extends Controller
{
    public function __construct(
        private Gateway $gateway,
        private RobloxLookupService $robloxLookup,
        private OrderAccessService $orderAccess
    ) {}

    private function available(): void
    {
        abort_unless(config('games.availability.roblox') === true, 503, 'Layanan Roblox belum dibuka.');
        if ($this->gateway->mode() === 'production') {
            abort_unless($this->gateway->ready() && request()->getSchemeAndHttpHost() === $this->gateway->origin(), 503);
        }
    }

    public function index()
    {
        $this->available();
        $game = Catalog::game();

        $settings = Catalog::settings();

        return response()->view('hrz-roblox.index', [
            'game' => $game, 'settings' => $settings,
            'savedAccounts' => app(\App\Services\StorefrontSavedAccounts::class)->forGame(request(), $game),
            'available' => $settings['allowed'] !== [] && Catalog::product($game) !== null,
            'sandbox' => $this->gateway->mode() === 'sandbox',
            'methods' => config('hrz_robux.methods'),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function quantityRules(): array
    {
        return [
            'robux' => ['bail', 'required', 'integer', 'regex:/^[1-9][0-9]{0,8}$/D'],
            'voucher' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function quote(Request $request)
    {
        $this->available();
        $v = $request->validate($this->quantityRules());
        abort_unless(Catalog::product(Catalog::game()), 409, 'Top up Robux sedang tidak tersedia.');

        return response()->json(Catalog::price((int) $v['robux'], $v['voucher'] ?? null))
            ->header('Cache-Control', 'no-store');
    }

    public function profile(Request $request)
    {
        $this->available();

        $validated = $request->validate([
            'username' => [
                'required_without:saved_account',
                'prohibits:saved_account',
                'string',
                'regex:/^[a-zA-Z0-9_]{3,20}$/D',
            ],
            'saved_account' => ['required_without:username', 'string', 'regex:/^[1-9][0-9]{0,17}$/D'],
        ], [
            'username.regex' =>
                'Gunakan username Roblox sepanjang 3–20 karakter.',
        ]);

        try {
            if (isset($validated['saved_account'])) {
                $customer = $request->user('web');
                abort_unless($customer && $customer->role === 'customer', 404);
                $saved = $customer->savedGameAccounts()->whereHas('game', fn ($query) => $query->where('slug', 'roblox'))
                    ->findOrFail($validated['saved_account']);
                $profile = $this->robloxLookup->profileById($saved->game_user_id);
            } else {
                $profile = $this->robloxLookup->profile($validated['username']);
            }
            abort_unless(\App\Services\PlayerVerification::robloxIdentity($profile), 422, 'Identitas akun tidak valid.');
        } catch (HttpExceptionInterface $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode())
                ->header('Cache-Control', 'no-store');
        }

        $user = [
            'name' => $profile['name'],
            'id' => $profile['id'],
            'display' => $profile['display'],
        ];

        $proof = Str::random(48);

        Cache::put('hrz:rbx:proof:'.$proof, [
            'sid' => $request->session()->getId(),
            'user' => $user,
        ] + \App\Services\PlayerVerification::context($request, 'roblox'), 600);

        return response()->json($user + [
            'avatar' => $profile['avatar'],
            'proof' => $proof,
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        $this->available();
        $v = $request->validate($this->quantityRules() + [
            'username' => ['required', 'string', 'max:20'], 'proof' => ['required', 'string', 'alpha_num:ascii', 'size:48'],
            'payment_choice' => ['required', 'string', Rule::in(array_keys(config('hrz_robux.methods')))],
            'contact_phone' => ['nullable', 'string', 'regex:/^\+628[0-9]{8,11}$/D'],
            'account_confirmed' => ['accepted'],
            'quote' => ['required', 'integer', 'min:1'],
            'customer_email' => ['required', 'string', 'email:rfc', 'max:255'], 'confirmed' => ['accepted'],
        ], [
            'account_confirmed.accepted' => 'Konfirmasi username Roblox terlebih dahulu.',
            'customer_email.email' => 'Periksa alamat email kontak.',
            'contact_phone.regex' => 'Periksa nomor HP Indonesia.',
            'robux.*' => 'Ketik jumlah Robux dalam angka bulat.',
            'payment_choice.*' => 'Pilih cara bayar yang tersedia.',
        ]);
        $key = 'hrz:rbx:proof:'.$v['proof'];
        $data = Cache::get($key);
        abort_unless(\App\Services\PlayerVerification::valid($request, $data, 'roblox')
            && \App\Services\PlayerVerification::robloxIdentity($data['user'] ?? null)
            && $v['username'] === $data['user']['name'], 419, 'Cek ulang akun Roblox.');
        $user = $data['user'];
        $mode = $this->gateway->mode();
        $customerId = $request->user()?->getAuthIdentifier();
        // Satu bukti per invoice. Percobaan ulang dari sesi yang sama mengembalikan invoice sebelumnya.
        $ref = ($mode === 'sandbox' ? 'HRZRS' : 'HRZRP').strtoupper(substr(hash_hmac('sha256', $v['proof'], config('app.key')), 0, 24));
        $result = DB::transaction(function () use ($ref, $user, $mode, $v, $customerId, $request) {
            $game = Catalog::game(true);
            $prior = DB::table('hrz_roblox_checkouts')->where('reference', $ref)->lockForUpdate()->first();
            if ($prior) {
                $priorOrder = $this->checkoutOrder($prior);
                $this->orderAccess->authorize($request, $priorOrder);
                $same = DB::table('orders')->where('id', $prior->order_id)
                    ->where('customer_email', mb_strtolower($v['customer_email']))->exists()
                    && (int) $prior->robux === (int) $v['robux']
                    && $prior->payment_choice === $v['payment_choice']
                    && ($prior->contact_phone ? Crypt::decryptString($prior->contact_phone) : null) === ($v['contact_phone'] ?? null)
                    && (int) $prior->total === (int) $v['quote'];
                abort_unless($same, 409, 'Sudah ada invoice. Cek ulang akun untuk membuat pesanan baru.');

                return ['id' => $priorOrder->id, 'created' => false];
            }
            $product = Catalog::product($game, true);
            abort_unless($product, 409, 'Produk Robux sedang tidak tersedia. Muat ulang halaman.');
            $pack = Catalog::price((int) $v['robux'], $v['voucher'] ?? null);
            abort_unless($pack['price'] === (int) $v['quote'], 409, 'Harga berubah. Muat ulang halaman dan periksa total.');
            $now = now();
            $expiry = $now->copy()->addHour();
            $order = [
                'order_code' => $ref, 'game_id' => $game->id, 'game_user_id' => $user['name'], 'game_zone_id' => null,
                'customer_email' => mb_strtolower($v['customer_email']), 'total_amount' => $pack['price'],
                'status' => 'pending', 'payment_status' => 'unpaid', 'created_at' => $now, 'updated_at' => $now,
            ];
            if (Schema::hasColumn('orders', 'expires_at')) {
                $order['expires_at'] = $expiry;
            }
            $order['user_id'] = $customerId;
            $order['checkout_channel'] = 'roblox';
            $order['payment_mode'] = $mode;
            $id = DB::table('orders')->insertGetId($order);
            $item = [
                'order_id' => $id, 'game_product_id' => $product->id, 'product_code' => Catalog::SKU,
                'product_name' => ($mode === 'sandbox' ? '[SANDBOX] ' : '').$pack['qty'].' Robux',
                'amount' => $pack['qty'], 'unit' => 'Robux', 'quantity' => 1, 'price' => $pack['price'],
                'subtotal' => $pack['price'], 'created_at' => $now, 'updated_at' => $now,
            ];
            DB::table('order_items')->insert(array_intersect_key($item, array_flip(Schema::getColumnListing('order_items'))));
            DB::table('hrz_roblox_checkouts')->insert([
                'order_id' => $id, 'reference' => $ref, 'mode' => $mode, 'profile_id' => $user['id'], 'display_name' => $user['display'],
                'payment_choice' => $v['payment_choice'], 'used_voucher' => $pack['voucher'],
                'contact_phone' => empty($v['contact_phone']) ? null : Crypt::encryptString($v['contact_phone']),
                'robux' => $pack['qty'], 'regular' => $pack['regular'], 'total' => $pack['price'],
                'created_at' => $now, 'updated_at' => $now, 'expires_at' => $expiry,
            ]);

            // Aktifkan pemulihan invoice untuk guest Roblox.
            if ($customerId === null) {
                DB::table('guest_invoice_recoveries')->insert([
                    'order_id' => $id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return ['id' => $id, 'created' => true];

        });

        if ($result['created'] && $customerId === null) {
            $createdOrder = Order::query()->findOrFail($result['id']);
            $this->orderAccess->grantGuestAccess($request, $createdOrder);
        }

        return response()->json(['url' => route('hrz.rbx.receipt', $ref, false)], 201);
    }

    private function find(string $ref): object
    {
        abort_unless(preg_match('/^HRZR[SP][A-F0-9]{24}$/D', $ref), 404);

        return DB::table('hrz_roblox_checkouts')->where('reference', $ref)->firstOrFail();
    }

    private function checkoutOrder(object $row): Order
    {
        return Order::query()
            ->whereKey($row->order_id)
            ->where('order_code', $row->reference)
            ->where('checkout_channel', 'roblox')
            ->where('payment_mode', $row->mode)
            ->firstOrFail();
    }

    public function receipt(Request $request, string $ref)
    {
        $row = $this->find($ref);
        $authorizedOrder = $this->checkoutOrder($row);
        $this->orderAccess->authorize($request, $authorizedOrder);
        $order = (object) $authorizedOrder->getRawOriginal();
        $underReview = $row->state === 'review' || PaymentReviewService::isHeld((int) $order->id);
        $canPay = !$underReview && $row->mode === $this->gateway->mode() && config('games.availability.roblox')
            && ($row->mode !== 'production' || Catalog::permits((int) $row->robux))
            && $order->status === 'pending' && $order->payment_status === 'unpaid'
            && in_array($row->state, ['new', 'snap', 'pending'], true) && Carbon::parse($row->expires_at)->isFuture();
        $ready = $this->gateway->ready() && $row->mode === $this->gateway->mode();

        return response()->view('hrz-roblox.receipt', [
            'underReview' => $underReview,
            'row' => $row, 'order' => $order, 'canPay' => $canPay, 'ready' => $ready,
            'js' => $this->gateway->js(), 'client' => $this->gateway->key('client'),
        ])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function pay(Request $request, string $ref)
    {
        $this->available();
        $row = $this->find($ref);
        $this->orderAccess->authorize($request, $this->checkoutOrder($row));
        abort_if($row->mode === 'production' && ! Catalog::permits((int) $row->robux), 409);

        return $this->attempt(fn () => ['token' => $this->gateway->token($ref)]);
    }

    public function sync(Request $request, string $ref)
    {
        $row = $this->find($ref);
        $this->orderAccess->authorize($request, $this->checkoutOrder($row));

        return $this->attempt(function () use ($row) {
            $this->gateway->check($row);

            return ['ok' => true];
        });
    }

    public function notify(Request $request)
    {
        $payload = $request->json()->all();
        $this->gateway->verify($payload);
        if (str_starts_with($payload['order_id'], 'payment_notif_test_')) {
            return response()->json(['ok' => true]);
        }
        $row = $this->find($payload['order_id']);
        abort_unless(preg_match('/^'.(int) $row->total.'(?:\.0{1,2})?$/D', $payload['gross_amount']), 422);

        return $this->attempt(function () use ($row) {
            $this->gateway->check($row);

            return ['ok' => true];
        });
    }

    private function attempt(callable $work)
    {
        try {
            return response()->json($work())->header('Cache-Control', 'no-store');
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            logger()->warning('HRZPLAY Roblox | Midtrans', ['type' => get_class($e)]);

            return response()->json(['message' => 'Transaksi belum bisa dikonfirmasi. Coba lagi sebentar.'], 503);
        }
    }
}
