<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use RuntimeException;
use Throwable;

class MidtransService
{
    private function paymentMode(): string
    {
        return config('services.midtrans.is_production', false)
            ? 'production'
            : 'sandbox';
    }

    /**
     * Retain the existing SDK configuration and reject mismatched keys.
     */
    private function configure(): void
    {
        $serverKey = trim((string) config('services.midtrans.server_key', ''));

        $production = $this->paymentMode() === 'production';
        $prefix = $production ? 'Mid-server-' : 'SB-Mid-server-';

        if (!str_starts_with($serverKey, $prefix)) {
            throw new RuntimeException('Midtrans Server Key tidak sesuai dengan mode pembayaran.');
        }

        Config::$serverKey = $serverKey;
        Config::$isProduction = $production;
        Config::$isSanitized = (bool) config('services.midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('services.midtrans.is_3ds', true);
    }

    /**
     * Reserve one gateway attempt under the order lock before any API call.
     * An uncertain result must never create an additional transaction.
     */
    public function createSnapTransaction(Order $order): OrderPayment
    {
        $this->configure();

        $mode = $this->paymentMode();

        $reservation = DB::transaction(function () use ($order, $mode) {
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertPayable($lockedOrder, $mode);

            $grossAmount = (int) $lockedOrder->total_amount;

            if ($grossAmount < 1) {
                throw new RuntimeException('Nominal pembayaran tidak valid.');
            }

            // Order lock serializes reservation requests for the same invoice.
            // Do not acquire payment row locks here: the webhook locks payment
            // before order. Read the committed payment rows under the order lock.
            $existing = $lockedOrder->payments()
                ->where('gateway', 'midtrans')
                ->latest('id')
                ->limit(2)
                ->get();

            if ($existing->count() > 1) {
                throw new RuntimeException('Pesanan memiliki beberapa percobaan pembayaran. Hubungi HRZPLAY.');
            }

            if ($existing->isNotEmpty()) {
                $payment = $existing->first();

                if ((int) $payment->gross_amount !== $grossAmount) {
                    throw new RuntimeException('Nominal transaksi sebelumnya tidak sesuai.');
                }

                if (
                    $payment->status === 'pending' &&
                    is_string($payment->snap_token) &&
                    $payment->snap_token !== '' &&
                    $this->validRedirectUrl($payment->redirect_url, $mode) &&
                    ($payment->expires_at === null || $payment->expires_at->isFuture())
                ) {
                    return [
                        'payment' => $payment,
                        'create' => false,
                    ];
                }

                // A missing token does not prove that Midtrans rejected the request.
                // Never create another gateway order ID automatically.
                throw new RuntimeException(
                    'Percobaan pembayaran sebelumnya perlu diperiksa. Hubungi HRZPLAY.'
                );
            }

            // Validate the complete request before creating a reservation.
            $lockedOrder->load('items');

            $items = $this->buildItemDetails($lockedOrder, $grossAmount);

            $gatewayOrderId = 'HRZP-'
                . $lockedOrder->id
                . '-'
                . Str::upper(Str::random(8));

            $payment = $lockedOrder->payments()->create([
                'gateway' => 'midtrans',
                'gateway_order_id' => $gatewayOrderId,
                'gross_amount' => $grossAmount,
                'status' => 'pending',
            ]);

            return [
                'payment' => $payment,
                'create' => true,
                'params' => [
                    'transaction_details' => [
                        'order_id' => $gatewayOrderId,
                        'gross_amount' => $grossAmount,
                    ],
                    'item_details' => $items,
                    'customer_details' => [
                        'first_name' => 'Pelanggan HRZPLAY',
                        'email' => $lockedOrder->customer_email,
                    ],
                ],
            ];
        });

        /** @var OrderPayment $payment */
        $payment = $reservation['payment'];

        if (!$reservation['create']) {
            // The same valid Snap transaction is returned on subsequent requests.
            return $payment;
        }

        // No database row locks are held during the external Midtrans request.
        // The committed pending reservation prevents concurrent creation.
        try {
            $response = Snap::createTransaction($reservation['params']);

            $token = $response->token ?? null;
            $redirectUrl = $response->redirect_url ?? null;

            if (
                !is_string($token) ||
                $token === '' ||
                strlen($token) > 255 ||
                !$this->validRedirectUrl($redirectUrl, $mode)
            ) {
                throw new RuntimeException('Respons Snap tidak lengkap atau tidak valid.');
            }

            $payment = DB::transaction(function () use ($payment, $token, $redirectUrl, $mode) {
                // Match the lock order used by PaymentController::notification().
                $lockedPayment = OrderPayment::query()
                    ->whereKey($payment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedOrder = Order::query()
                    ->whereKey($lockedPayment->order_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $lockedOrder->checkout_channel !== 'regular' ||
                    $lockedOrder->payment_mode !== $mode ||
                    (int) $lockedOrder->total_amount !== (int) $lockedPayment->gross_amount ||
                    $lockedPayment->gateway_order_id !== $payment->gateway_order_id
                ) {
                    throw new RuntimeException('Identitas pembayaran berubah.');
                }

                // Keep the authoritative status if a webhook has already arrived.
                $lockedPayment->forceFill([
                    'snap_token' => $token,
                    'redirect_url' => $redirectUrl,
                ])->saveOrFail();

                return $lockedPayment;
            });

            // Do not redirect if the invoice has become non-payable.
            $currentOrder = Order::query()->findOrFail($payment->order_id);
            $this->assertPayable($currentOrder, $mode);

            if ($payment->status !== 'pending') {
                throw new RuntimeException('Status pembayaran sudah berubah.');
            }

            return $payment;
        } catch (Throwable $exception) {
            // Do not mark an uncertain gateway result failed or create a new ID.
            // A timeout or lost response can happen after Midtrans accepted it.
            Log::warning('HRZPLAY Midtrans attempt needs reconciliation.', [
                'order_id' => $order->getKey(),
                'payment_id' => $payment->id,
                'gateway_order_id' => $payment->gateway_order_id,
                'type' => $exception::class,
            ]);

            throw new RuntimeException(
                'Pembayaran belum dapat disiapkan. Jangan membuat pembayaran lain sebelum status diperiksa.',
                0,
                $exception
            );
        }
    }

    private function assertPayable(Order $order, string $mode): void
    {
        if (
            $order->checkout_channel !== 'regular' ||
            PaymentReviewService::isHeld((int) $order->id) ||
            $order->payment_mode !== $mode ||
            $order->status !== 'pending' ||
            $order->payment_status !== 'unpaid' ||
            ($order->expires_at !== null && !$order->expires_at->isFuture()) ||
            empty($order->customer_email)
        ) {
            throw new RuntimeException('Pesanan ini sudah tidak tersedia untuk pembayaran.');
        }
    }

    private function validRedirectUrl(mixed $url, string $mode): bool
    {
        if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);

        $host = $mode === 'production'
            ? 'app.midtrans.com'
            : 'app.sandbox.midtrans.com';

        return is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && strtolower($parts['host'] ?? '') === $host
            && !isset($parts['user'])
            && !isset($parts['pass'])
            && (!isset($parts['port']) || $parts['port'] === 443)
            && str_starts_with($parts['path'] ?? '', '/snap/');
    }

    /**
     * Preserve the order item snapshot and validate the full amount.
     */
    private function buildItemDetails(Order $order, int $grossAmount): array
    {
        if ($order->items->isEmpty()) {
            throw new RuntimeException('Rincian produk pesanan tidak ditemukan.');
        }

        $items = $order->items->map(function ($item) {
            $price = (int) $item->price;
            $quantity = (int) $item->quantity;
            $subtotal = (int) $item->subtotal;

            if (
                $price < 0 ||
                $quantity < 1 ||
                ($price * $quantity) !== $subtotal
            ) {
                throw new RuntimeException('Rincian harga produk tidak valid.');
            }

            $productName = trim(
                preg_replace('/\s+/', ' ', (string) $item->product_name)
            );

            return [
                'id' => 'ITEM-' . $item->id,
                'price' => $price,
                'quantity' => $quantity,
                'name' => mb_substr($productName ?: 'Produk HRZPLAY', 0, 50),
            ];
        })->values()->all();

        $itemsTotal = array_sum(array_map(
            fn ($item) => $item['price'] * $item['quantity'],
            $items
        ));

        if ($itemsTotal !== $grossAmount) {
            throw new RuntimeException('Total rincian produk tidak sesuai dengan total pesanan.');
        }

        return $items;
    }
}
