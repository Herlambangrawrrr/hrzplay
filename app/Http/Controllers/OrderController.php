<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GameProduct;
use App\Models\Order;
use App\Services\OrderAccessService;
use App\Services\PaymentReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(
        private OrderAccessService $orderAccess
    ) {}

    public function store(Request $request, Game $game)
    {
        if (!$game->is_active || $game->status !== 'available'
            || $game->slug === 'roblox' || !config('games.availability.'.$game->slug, false)) {
            abort(404);
        }

        // Identitas pemilik berasal dari autentikasi Laravel.
        $customerId = $request->user()?->getAuthIdentifier();

        // Normalisasi email kontak.
        $email = $request->input('customer_email');

        if (is_string($email)) {
            $request->merge([
                'customer_email' => mb_strtolower(trim($email)),
            ]);
        }

        // Tentukan kebutuhan identitas tambahan.
        $idType = strtolower($game->id_type ?? '');

        $requiresSecondaryId =
            str_contains($idType, 'zone') ||
            str_contains($idType, 'server');

        $validated = $request->validate([
            'user_id' => ['required', 'string', 'max:100'],
            'zone_id' => [
                $requiresSecondaryId ? 'required' : 'nullable',
                'string',
                'max:100',
            ],
            'customer_email' => [
                'required', 'string', 'email', 'max:255',
            ],
            'product_id' => ['required', 'integer'],
        ], [
            'user_id.required' => 'Identitas akun wajib diisi.',
            'zone_id.required' => 'Zone ID atau Server wajib diisi.',
            'customer_email.required' => 'Email kontak wajib diisi.',
            'customer_email.email' => 'Format email kontak belum valid.',
            'customer_email.max' => 'Email kontak maksimal 255 karakter.',
            'product_id.required' => 'Silakan pilih nominal produk.',
            'product_id.integer' => 'Pilihan produk tidak valid.',
        ]);

        // Pastikan produk tersedia dan merupakan milik game tersebut.
        $product = GameProduct::query()
            ->where('id', $validated['product_id'])
            ->where('game_id', $game->id)
            ->where('is_active', true)
            ->first();

        if (!$product) {
            throw ValidationException::withMessages([
                'product_id' => 'Produk tidak tersedia atau sudah dinonaktifkan.',
            ]);
        }

        // Simpan pesanan beserta snapshot produk secara atomik.
        $order = DB::transaction(function () use (
            $game,
            $product,
            $validated,
            $customerId
        ) {
            $order = new Order([
                'order_code' => 'HRZ'
                    . now()->format('ymdHis')
                    . strtoupper(Str::random(6)),

                'game_id' => $game->id,
                'game_user_id' => $validated['user_id'],
                'game_zone_id' => $validated['zone_id'] ?? null,
                'customer_email' => $validated['customer_email'],
                'total_amount' => $product->price,
                'status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            // Atribut internal ditetapkan oleh backend.
            $order->user_id = $customerId;
            $order->checkout_channel = 'regular';
            $order->payment_mode = null;

            $order->saveOrFail();

            $order->items()->create([
                'game_product_id' => $product->id,
                'product_name' => $product->name,
                'product_code' => $product->code,
                'amount' => $product->amount,
                'unit' => $product->unit,
                'price' => $product->price,
                'quantity' => 1,
                'subtotal' => $product->price,
            ]);
            // Aktifkan pemulihan invoice khusus guest checkout.
            if ($customerId === null) {
                $order->guestInvoiceRecovery()->create([]);
            }

            return $order;
        });

        // Berikan akses guest setelah transaksi database berhasil.
        if ($order->user_id === null) {
            $this->orderAccess->grantGuestAccess(
                $request,
                $order
            );
        }

        return redirect()->route('orders.show', [
            'orderCode' => $order->order_code,
        ]);
    }

    public function show(Request $request, string $orderCode)
    {
        $order = Order::query()
            ->where('order_code', $orderCode)
            ->where('checkout_channel', 'regular')
            ->firstOrFail();

        // Validasi hak akses sebelum memuat detail transaksi.
        $this->orderAccess->authorize($request, $order);

        $order->load([
            'game',
            'items',
            'payments' => fn ($query) => $query->orderByDesc('id'),
        ]);

        $underReview = PaymentReviewService::isHeld((int) $order->id);

        return response()
            ->view('orders.show', compact('order', 'underReview'))
            ->header('Cache-Control', 'private, no-store');
    }
}
