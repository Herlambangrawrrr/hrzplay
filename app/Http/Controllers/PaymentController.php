<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderActivity;
use App\Models\OrderPayment;
use App\Services\MidtransService;
use App\Services\OrderAccessService;
use App\Services\PaymentReviewService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Throwable;

class PaymentController extends Controller
{
    /**
     * Create or reuse a Snap transaction, then redirect the customer
     * to the Midtrans-hosted payment page.
     */
    public function create(
        Request $request,
        string $orderCode,
        MidtransService $midtransService,
        OrderAccessService $orderAccess
    ): RedirectResponse {
        $order = Order::query()
            ->where('order_code', $orderCode)
            ->where('checkout_channel', 'regular')
            ->firstOrFail();

        $orderAccess->authorize($request, $order);

        if (PaymentReviewService::isHeld((int) $order->id)) {
            return redirect()
                ->route('orders.show', ['orderCode' => $order->order_code])
                ->with('error', 'Pembayaran sedang ditinjau. Hubungi HRZPLAY untuk bantuan.');
        }

        if ($order->status !== 'pending') {
            return redirect()
                ->route('orders.show', ['orderCode' => $order->order_code])
                ->with('error', 'Pesanan ini sudah tidak dapat dibayar.');
        }

        if ($order->payment_status === 'paid') {
            return redirect()
                ->route('orders.show', ['orderCode' => $order->order_code])
                ->with('success', 'Pembayaran pesanan ini sudah dikonfirmasi.');
        }

        if (empty($order->customer_email)) {
            return redirect()
                ->route('orders.show', ['orderCode' => $order->order_code])
                ->with('error', 'Email kontak pesanan belum tersedia. Hubungi HRZPLAY untuk bantuan.');
        }

        if ($order->payment_status !== 'unpaid') {
            return redirect()
                ->route('orders.show', ['orderCode' => $order->order_code])
                ->with('error', 'Pembayaran pesanan ini tidak tersedia.');
        }

        try {
            // Pin the gateway environment before the first payment attempt.
            $mode = $this->paymentMode();
            $order = DB::transaction(function () use ($order, $mode, $request, $orderAccess) {
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                $orderAccess->authorize($request, $locked);

                if ($locked->checkout_channel !== 'regular'
                    || $locked->status !== 'pending'
                    || $locked->payment_status !== 'unpaid') {
                    throw new \RuntimeException('Pesanan tidak tersedia untuk pembayaran.');
                }

                if ($locked->payment_mode === null) {
                    if ($locked->payments()->where('gateway', 'midtrans')->exists()) {
                        throw new \RuntimeException('Mode pembayaran historis membutuhkan verifikasi administrator.');
                    }

                    $locked->payment_mode = $mode;
                    $locked->saveOrFail();
                }

                if ($locked->payment_mode !== $mode) {
                    throw new \RuntimeException('Mode pembayaran tidak sesuai.');
                }

                return $locked;
            });

            $payment = $midtransService->createSnapTransaction($order);

            if (empty($payment->redirect_url)) {
                throw new \RuntimeException('URL pembayaran Midtrans tidak tersedia.');
            }

            return redirect()->away($payment->redirect_url);
        } catch (Throwable $exception) {
            Log::error('HRZPLAY failed to start Midtrans payment.', [
                'order_code' => $order->order_code,
                'type' => $exception::class,
            ]);

            return redirect()
                ->route('orders.show', ['orderCode' => $order->order_code])
                ->with('error', 'Pembayaran belum dapat disiapkan. Silakan coba kembali.');
        }
    }

    /**
     * Redirect pelanggan tanpa menggunakan URL return sebagai bukti lunas.
     */
    public function finish(Request $request, OrderAccessService $orderAccess)
    {
        $raw = $request->query('order_id');
        if (!is_string($raw) || trim($raw) === '' || strlen($raw) > 50) {
            return response('Referensi pembayaran tidak ditemukan.', 400)
                ->header('Cache-Control', 'private, no-store');
        }

        $payment = OrderPayment::query()
            ->with('order')
            ->where('gateway', 'midtrans')
            ->where('gateway_order_id', trim($raw))
            ->firstOrFail();

        $order = $payment->order;
        abort_unless($order && $order->checkout_channel === 'regular', 404);
        $orderAccess->authorize($request, $order);

        return response('', 302)
            ->header('Location', '/orders/' . rawurlencode($order->order_code))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function paymentMode(): string
    {
        return config('services.midtrans.is_production', false)
            ? 'production'
            : 'sandbox';
    }

    /**
     * Use the server key to read the current status directly from Midtrans.
     */
    private function verifiedStatus(string $orderId): array
    {
        $key = (string) config('services.midtrans.server_key', '');
        if ($key === '') {
            throw new \RuntimeException('Midtrans Server Key belum dikonfigurasi.');
        }

        $host = $this->paymentMode() === 'production'
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        $response = Http::acceptJson()
            ->withBasicAuth($key, '')
            ->withoutRedirecting()
            ->connectTimeout(3)
            ->timeout(8)
            ->get($host . '/v2/' . rawurlencode($orderId) . '/status');

        $data = $response->json();
        if (!$response->successful() || !is_array($data)) {
            throw new \RuntimeException('Status Midtrans belum tersedia.');
        }

        return $data;
    }

    private function amountMatches(mixed $value, int $expected): bool
    {
        return (is_string($value) || is_int($value))
            && $expected > 0
            && preg_match('/\A' . $expected . '(?:\.0{1,2})?\z/', (string) $value) === 1;
    }

    /**
     * Receive Midtrans HTTP notification.
     * This endpoint must be registered in routes/api.php (not web.php),
     * so it is not blocked by the browser CSRF middleware.
     */
    public function notification(Request $request): JsonResponse
    {
        $payload = $request->all();

        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $receivedSignature = $payload['signature_key'] ?? null;
        $signatureSecretKey = (string) config('services.midtrans.signature_key', '');

        if (
            !is_string($orderId) || $orderId === '' || strlen($orderId) > 50 ||
            !is_string($statusCode) || !preg_match('/\A[0-9]{3}\z/', $statusCode) ||
            !is_string($grossAmount) || !preg_match('/\A[0-9]{1,20}(?:\.[0-9]{1,2})?\z/', $grossAmount) ||
            !is_string($receivedSignature) || strlen($receivedSignature) !== 128
        ) {
            return response()->json([
                'message' => 'Invalid notification payload.',
            ], 400);
        }

        if ($signatureSecretKey === '') {
            Log::critical('Midtrans Signature Secret Key is not configured.');

            return response()->json([
                'message' => 'Notification verification is not configured.',
            ], 500);
        }

        // Midtrans signature format:
        // SHA512(order_id + status_code + gross_amount + SignatureSecretKey)
        $expectedSignature = hash(
            'sha512',
            $orderId . $statusCode . $grossAmount . $signatureSecretKey
        );

        if (!hash_equals($expectedSignature, $receivedSignature)) {
            Log::warning('HRZPLAY rejected Midtrans notification: invalid signature.', [
                'gateway_order_id' => $orderId,
            ]);

            return response()->json([
                'message' => 'Invalid signature.',
            ], 403);
        }

        // Dashboard test notifications must not touch real orders.
        if (str_starts_with($orderId, 'payment_notif_test_')) {
            return response()->json(['message' => 'Midtrans test notification received.'], 200);
        }

        $payment = OrderPayment::query()
            ->with('order')
            ->where('gateway', 'midtrans')
            ->where('gateway_order_id', $orderId)
            ->first();

        if (!$payment || !$payment->order
            || $payment->order->checkout_channel !== 'regular') {
            return response()->json(['message' => 'Payment not found.'], 404);
        }

        if ($payment->order->payment_mode !== $this->paymentMode()) {
            Log::warning('HRZPLAY Midtrans payment mode requires reconciliation.', [
                'payment_id' => $payment->id,
            ]);
            return response()->json(['message' => 'Payment mode requires reconciliation.'], 503);
        }

        if (!$this->amountMatches($grossAmount, (int) $payment->gross_amount)
            || (int) $payment->gross_amount !== (int) $payment->order->total_amount) {
            return response()->json(['message' => 'Transaction amount mismatch.'], 422);
        }

        // The signature does not authenticate all status fields.
        // Only use status data obtained directly from the gateway.
        try {
            $payload = $this->verifiedStatus($orderId);
        } catch (Throwable $exception) {
            Log::warning('HRZPLAY failed to verify Midtrans status.', [
                'payment_id' => $payment->id,
                'type' => $exception::class,
            ]);
            return response()->json(['message' => 'Unable to verify transaction.'], 503);
        }

        if (($payload['order_id'] ?? null) !== $orderId
            || ($payload['currency'] ?? 'IDR') !== 'IDR'
            || !$this->amountMatches($payload['gross_amount'] ?? null, (int) $payment->gross_amount)
            || !is_string($payload['transaction_id'] ?? null)
            || $payload['transaction_id'] === ''
            || strlen($payload['transaction_id']) > 100
            || !is_string($payload['transaction_status'] ?? null)) {
            return response()->json(['message' => 'Transaction verification mismatch.'], 422);
        }

        $statusCode = (string) ($payload['status_code'] ?? '');
        $transactionStatus = strtolower($payload['transaction_status']);
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? ''));

        $reviewReason = in_array($transactionStatus, [
            'settlement', 'capture', 'authorize', 'pending', 'expire', 'cancel', 'deny', 'refund',
        ], true) ? null : PaymentReviewService::reasonForStatus($transactionStatus);

        $isSuccessful = $statusCode === '200'
            && (
                ($transactionStatus === 'settlement' && ($fraudStatus === '' || $fraudStatus === 'accept'))
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept')
            );

        $isRefund = $transactionStatus === 'refund';

        $paymentStatus = match ($transactionStatus) {
            'settlement' => $isSuccessful ? 'paid' : 'pending',
            'capture' => $isSuccessful ? 'paid' : 'pending',
            'pending' => 'pending',
            'expire' => 'expired',
            'cancel' => 'cancelled',
            'deny' => 'failed',
            'refund' => 'refunded',
            default => 'pending',
        };

        try {
            DB::transaction(function () use (
                $payment,
                $payload,
                $paymentStatus,
                $transactionStatus,
                $isSuccessful,
                $isRefund,
                $reviewReason
            ): void {
                /** @var OrderPayment $lockedPayment */
                $lockedPayment = OrderPayment::query()
                    ->whereKey($payment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                /** @var Order $order */
                $order = Order::query()
                    ->whereKey($lockedPayment->order_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($order->checkout_channel !== 'regular'
                    || $order->payment_mode !== $this->paymentMode()
                    || (int) $order->total_amount !== (int) $lockedPayment->gross_amount
                    || !$this->amountMatches($payload['gross_amount'] ?? null, (int) $lockedPayment->gross_amount)
                    || ($lockedPayment->gateway_transaction_id !== null
                        && $lockedPayment->gateway_transaction_id !== $payload['transaction_id'])) {
                    throw new \RuntimeException('Transaction identity changed.');
                }

                if ($reviewReason !== null) {
                    PaymentReviewService::hold(
                        (int) $order->id,
                        'regular',
                        $lockedPayment->gateway_order_id,
                        $reviewReason
                    );

                    return;
                }

                // A refunded payment cannot be restored by a stale status response.
                if ($lockedPayment->status === 'refunded' || $order->payment_status === 'refunded') {
                    if ($isSuccessful && $lockedPayment->status !== 'refunded') {
                        PaymentReviewService::hold(
                            (int) $order->id,
                            'regular',
                            $lockedPayment->gateway_order_id,
                            'late_success_after_refund'
                        );
                    }

                    return;
                }

                $orderWasAlreadyPaid = $order->payment_status === 'paid';
                $paymentWasAlreadyPaid = $lockedPayment->status === 'paid';

                // Never let an old/replayed non-success notification downgrade a paid order.
                // A successful notification is still allowed through so a missing audit event
                // can be backfilled safely for payments that were paid before this patch.
                if (!$isSuccessful && !$isRefund && ($paymentWasAlreadyPaid || $orderWasAlreadyPaid)) {
                    return;
                }

                // Ignore stale non-success notifications after a terminal failure/expiry.
                // A genuine late success is still accepted because funds may have arrived.
                if (
                    !$isSuccessful
                    && !$isRefund
                    && in_array($lockedPayment->status, ['failed', 'expired', 'cancelled'], true)
                ) {
                    return;
                }

                $now = now();
                $transactionId = $payload['transaction_id'] ?? $lockedPayment->gateway_transaction_id;
                $paymentType = $payload['payment_type'] ?? $lockedPayment->payment_type;

                // Keep the existing timestamp as a safe fallback, but prefer the
                // authoritative transaction time supplied by Midtrans.
                $paidAt = $lockedPayment->paid_at ?? $now;

                if ($isSuccessful) {
                    // Midtrans timestamps use Western Indonesian Time (GMT+7).
                    // For settlement, settlement_time is the actual payment confirmation time.
                    // For accepted capture, use transaction_time.
                    $timestampFields = $transactionStatus === 'settlement'
                        ? ['settlement_time', 'transaction_time']
                        : ['transaction_time'];

                    foreach ($timestampFields as $timestampField) {
                        $midtransTimestamp = trim((string) ($payload[$timestampField] ?? ''));

                        if ($midtransTimestamp === '') {
                            continue;
                        }

                        try {
                            $parsedPaidAt = Carbon::createFromFormat(
                                '!Y-m-d H:i:s',
                                $midtransTimestamp,
                                'Asia/Jakarta'
                            );

                            if ($parsedPaidAt !== false) {
                                // Store dates in UTC; presentation can convert them to WIB.
                                $paidAt = $parsedPaidAt->utc();
                                break;
                            }
                        } catch (Throwable $exception) {
                            Log::warning('HRZPLAY could not parse Midtrans payment timestamp.', [
                                'gateway_order_id' => $lockedPayment->gateway_order_id,
                                'timestamp_field' => $timestampField,
                                'timestamp_value' => $midtransTimestamp,
                                'error' => $exception->getMessage(),
                            ]);
                        }
                    }
                }

                $update = [
                    'status' => $paymentStatus,
                    'gateway_transaction_id' => $transactionId,
                    'payment_type' => $paymentType,
                ];

                if ($isSuccessful) {
                    // Replayed notifications keep the original Midtrans transaction time.
                    $update['paid_at'] = $paidAt;
                }

                $lockedPayment->update($update);

                if ($isSuccessful) {
                    if ($orderWasAlreadyPaid && !$paymentWasAlreadyPaid) {
                        PaymentReviewService::hold(
                            (int) $order->id,
                            'regular',
                            $lockedPayment->gateway_order_id,
                            'additional_payment_after_confirmation'
                        );

                        return;
                    }

                    // Payment confirmation must not mark the top-up as completed.
                    // Fulfilment remains a separate admin operation.
                    // Midtrans is the source of truth for the actual payment time.
                    // This also corrects a later manual-confirmation timestamp when present.
                    $order->update([
                        'payment_status' => 'paid',
                        'paid_at' => $paidAt,
                    ]);

                    // Record one audit event per Midtrans transaction. Checking the
                    // gateway order ID makes this safe when Midtrans retries its webhook.
                    $gatewayOrderId = (string) $lockedPayment->gateway_order_id;
                    $activityAlreadyExists = OrderActivity::query()
                        ->where('order_id', $order->id)
                        ->where('event', 'payment_confirmed')
                        ->where('note', 'like', '%Gateway Order ID: ' . $gatewayOrderId . '%')
                        ->exists();

                    if (!$activityAlreadyExists) {
                        $methodLabel = $paymentType
                            ? strtoupper(str_replace('_', ' ', (string) $paymentType))
                            : 'Tidak diketahui';

                        $note = 'Pembayaran Midtrans berhasil dikonfirmasi otomatis melalui webhook.'
                            . ' Metode: ' . $methodLabel . '.'
                            . ' Gateway Order ID: ' . $gatewayOrderId . '.';

                        if (!empty($transactionId)) {
                            $note .= ' Transaction ID: ' . (string) $transactionId . '.';
                        }

                        OrderActivity::create([
                            'order_id' => $order->id,
                            'user_id' => null,
                            'event' => 'payment_confirmed',
                            'from_value' => 'unpaid',
                            'to_value' => 'paid',
                            'note' => $note,
                        ]);
                    }
                } elseif ($isRefund) {
                    $otherPaidAttempt = $order->payments()
                        ->where('id', '<>', $lockedPayment->id)
                        ->where('status', 'paid')
                        ->exists();

                    if ($otherPaidAttempt) {
                        PaymentReviewService::hold(
                            (int) $order->id,
                            'regular',
                            $lockedPayment->gateway_order_id,
                            'refund_with_multiple_paid_attempts'
                        );

                        return;
                    }

                    $order->update([
                        'payment_status' => 'refunded',
                    ]);

                    // Keep a refund audit entry idempotent as well.
                    $gatewayOrderId = (string) $lockedPayment->gateway_order_id;
                    $refundActivityExists = OrderActivity::query()
                        ->where('order_id', $order->id)
                        ->where('event', 'payment_refunded')
                        ->where('note', 'like', '%Gateway Order ID: ' . $gatewayOrderId . '%')
                        ->exists();

                    if (!$refundActivityExists) {
                        OrderActivity::create([
                            'order_id' => $order->id,
                            'user_id' => null,
                            'event' => 'payment_refunded',
                            'from_value' => 'paid',
                            'to_value' => 'refunded',
                            'note' => 'Pembayaran Midtrans dikembalikan melalui notifikasi webhook.'
                                . ' Gateway Order ID: ' . $gatewayOrderId . '.',
                        ]);
                    }
                }
            });
        } catch (Throwable $exception) {
            Log::error('HRZPLAY failed to process Midtrans notification.', [
                'gateway_order_id' => $orderId,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to process notification.',
            ], 500);
        }

        return response()->json([
            'message' => 'Notification received.',
        ], 200);
    }
}