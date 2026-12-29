<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderActivity;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class PaymentReviewService
{
    public static function reasonForStatus(string $status): string
    {
        return match ($status) {
            'partial_refund' => 'partial_refund',
            'chargeback' => 'chargeback',
            'partial_chargeback' => 'partial_chargeback',
            default => 'unexpected_gateway_status',
        };
    }

    public static function isHeld(int $orderId): bool
    {
        return OrderActivity::query()
            ->where('order_id', $orderId)
            ->where('event', 'payment_review_required')
            ->exists();
    }

    /**
     * Record a durable hold without changing the recorded financial status.
     * The order lock makes duplicate webhook deliveries idempotent.
     *
     * Call only from internal, verified payment processing.
     */
    public static function hold(
        int $orderId,
        string $source,
        string $reference,
        string $reason
    ): void {
        if (
            !in_array($source, ['regular', 'roblox'], true) ||
            !preg_match('/\A[A-Za-z0-9_-]{1,100}\z/', $reference) ||
            !preg_match('/\A[a-z0-9_]{1,64}\z/', $reason)
        ) {
            throw new InvalidArgumentException('Invalid payment review metadata.');
        }

        DB::transaction(function () use ($orderId, $source, $reference, $reason) {
            $order = Order::query()
                ->whereKey($orderId)
                ->lockForUpdate()
                ->firstOrFail();

            $note = 'Payment review required | source=' . $source
                . ' | reference=' . $reference
                . ' | reason=' . $reason;

            if (OrderActivity::query()
                ->where('order_id', $order->id)
                ->where('event', 'payment_review_required')
                ->where('note', $note)
                ->exists()) {
                return;
            }

            OrderActivity::create([
                'order_id' => $order->id,
                'user_id' => null,
                'event' => 'payment_review_required',
                'from_value' => $order->payment_status,
                'to_value' => 'review',
                'note' => $note,
            ]);
        });
    }
}
