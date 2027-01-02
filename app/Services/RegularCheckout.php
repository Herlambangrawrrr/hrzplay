<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GameProduct;
use App\Models\Order;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

final class RegularCheckout
{
    private const LEDGER = 'regular_checkout_intents';

    private function digest(string $domain, array $fields): string
    {
        return hash_hmac('sha256', 'regular:v1:'.$domain.':'.json_encode($fields, JSON_THROW_ON_ERROR), config('app.key'));
    }

    private function actor(Request $request): string
    {
        return $this->digest('actor', [$request->user()?->getAuthIdentifier(), $request->session()->getId()]);
    }

    public function issue(Request $request, Game $game): string
    {
        return Crypt::encryptString(json_encode([
            'purpose' => 'regular:v1',
            'nonce' => bin2hex(random_bytes(32)),
            'actor' => $this->actor($request),
            'game' => $game->getKey(),
            'issued' => now()->timestamp,
        ], JSON_THROW_ON_ERROR));
    }

    private function ticket(Request $request, Game $game): array
    {
        $value = $request->input('checkout_intent');
        abort_unless(is_string($value) && strlen($value) <= 2048, 419);
        try {
            $ticket = json_decode(Crypt::decryptString($value), true, 8, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            abort(419);
        }

        abort_unless(($ticket['purpose'] ?? null) === 'regular:v1'
            && is_string($ticket['nonce'] ?? null) && strlen($ticket['nonce']) === 64
            && is_int($ticket['issued'] ?? null) && $ticket['issued'] <= now()->timestamp
            && is_string($ticket['actor'] ?? null), 419);
        abort_unless(hash_equals($this->actor($request), $ticket['actor'])
            && ($ticket['game'] ?? null) === $game->getKey(), 404);

        return $ticket;
    }

    /** @return array{Order, bool} Committed order and whether this request created it. */
    public function submit(Request $request, Game $game, array $data): array
    {
        $ticket = $this->ticket($request, $game);
        $key = hash('sha256', 'regular:v1:'.$ticket['nonce']);
        $actor = $ticket['actor'];
        $customer = $request->user()?->getAuthIdentifier();
        $payload = $this->digest('payload', [
            $game->getKey(), $data['user_id'], $data['zone_id'], $data['customer_email'],
            $data['product_id'], 1, $data['expected_price'],
        ]);

        // A retry can only read a matching committed order, even after proof expiry.
        $existing = $this->recover($key, $actor, $payload, $customer, $game);
        if ($existing) {
            return [$existing, false];
        }

        // The form window limits new writes, never payment or invoice lifetime.
        abort_if($ticket['issued'] <= now()->timestamp - 1800, 419);
        if ($game->slug === 'mobile-legends' && $request->attributes->get('hrz.mlbb.verified') !== true) {
            throw ValidationException::withMessages(['user_id' => __('checkout.verify_again')]);
        }

        try {
            $order = DB::transaction(function () use ($game, $data, $customer, $key, $actor, $payload) {
                // Shared locks permit unrelated orders while preventing catalog edits during the snapshot.
                $current = Game::query()->whereKey($game->getKey())->where('slug', $game->slug)
                    ->where('is_active', true)->where('status', 'available')->sharedLock()->first();
                abort_unless($current && $current->id_type === $game->id_type, 404);
                $product = GameProduct::query()->whereKey($data['product_id'])->where('game_id', $game->id)
                    ->where('is_active', true)->sharedLock()->first();

                if (!$product || $product->code === null || $product->unit === null || $product->amount === null) {
                    throw ValidationException::withMessages(['product_id' => __('checkout.unavailable')]);
                }
                if ($data['expected_price'] !== $product->price) {
                    throw ValidationException::withMessages(['expected_price' => __('checkout.price_changed')]);
                }

                $order = new Order([
                    'order_code' => 'HRZ'.now()->format('ymdHis').Str::upper(Str::random(6)),
                    'game_id' => $game->id,
                    'game_user_id' => $data['user_id'],
                    'game_zone_id' => $data['zone_id'],
                    'customer_email' => $data['customer_email'],
                    'total_amount' => $product->price,
                    'status' => 'pending',
                    'payment_status' => 'unpaid',
                ]);
                $order->user_id = $customer;
                $order->checkout_channel = Order::CHANNEL_REGULAR;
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
                if ($customer === null) {
                    $order->guestInvoiceRecovery()->create([]);
                }
                // A competing insert must roll back ALL the preceding writes.
                DB::table(self::LEDGER)->insert([
                    'intent_hash' => $key, 'actor_hash' => $actor, 'payload_hash' => $payload,
                    'order_id' => $order->getKey(), 'created_at' => now(),
                ]);

                return $order;
            }, 3);

            return [$order, true];
        } catch (UniqueConstraintViolationException $failure) {
            // Outside the failed transaction, never reuse its snapshot or assume any unique error is a replay.
            $winner = $this->recover($key, $actor, $payload, $customer, $game);
            if (!$winner) {
                throw $failure;
            }

            return [$winner, false];
        }
    }

    private function recover(string $key, string $actor, string $payload, ?int $customer, Game $game): ?Order
    {
        $row = DB::table(self::LEDGER)->useWritePdo()->where('intent_hash', $key)->first();
        if (!$row) {
            return null;
        }
        abort_unless(hash_equals($row->actor_hash, $actor), 404);
        abort_unless(hash_equals($row->payload_hash, $payload), 409);

        $order = Order::onWriteConnection()->whereKey($row->order_id)->where('game_id', $game->id)
            ->where('checkout_channel', Order::CHANNEL_REGULAR)->where('user_id', $customer)
            ->when($customer === null, fn ($q) => $q->whereHas('guestInvoiceRecovery'))->first();
        abort_unless($order, 404);

        return $order;
    }
}
