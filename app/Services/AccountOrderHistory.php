<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;

final class AccountOrderHistory
{
    /**
     * Semua pembacaan berawal dari relasi milik pengguna di sesi web.
     * order_id unik di hrz_roblox_checkouts. Hanya status checkout yang dibaca.
     */
    public function ordersFor(User $user): Builder
    {
        $owned = $user->orders()->getQuery()
            ->select([
                'orders.id', 'orders.order_code', 'orders.game_id', 'orders.checkout_channel',
                'orders.payment_mode', 'orders.total_amount', 'orders.status',
                'orders.payment_status', 'orders.expires_at', 'orders.created_at',
                'rbx.state as rbx_state',
            ])
            ->whereIn('orders.checkout_channel', ['regular', 'roblox'])
            ->where(function (Builder $query) {
                $query->where('orders.payment_mode', 'production')->orWhereNull('orders.payment_mode');
                if (app()->environment('local', 'testing')) {
                    $query->orWhere('orders.payment_mode', 'sandbox');
                }
            })
            ->leftJoin('hrz_roblox_checkouts as rbx', static function (JoinClause $join) {
                $join->on('rbx.order_id', '=', 'orders.id')
                    ->on('rbx.reference', '=', 'orders.order_code')
                    ->on('rbx.mode', '=', 'orders.payment_mode')
                    ->where('orders.checkout_channel', '=', 'roblox');
            })
            ->withExists([
                'activities as held' => fn (Builder $activity) =>
                    $activity->where('event', 'payment_review_required'),
            ]);

        // Satu klasifikasi untuk daftar, prioritas dan hitungan. Tidak memberi izin membayar.
        $model = $owned->getModel();
        $states = $model->getConnection()->query()
            ->fromSub($owned->toBase(), 'owned')
            ->select('owned.*')
            ->selectRaw(<<<'SQL'
                CASE
                    WHEN held = 1 OR rbx_state = 'review' THEN 'on_review'
                    WHEN payment_status = 'refunded' THEN 'refunded'
                    WHEN status = 'cancelled' THEN 'cancelled'
                    WHEN status = 'failed' THEN 'failed'
                    WHEN payment_status = 'failed' THEN 'payment_failed'
                    WHEN status = 'completed' THEN 'completed'
                    WHEN status = 'processing' THEN 'processing'
                    WHEN payment_status = 'paid' THEN 'paid'
                    WHEN status = 'pending' AND payment_status = 'unpaid' THEN
                        CASE
                            WHEN expires_at IS NOT NULL AND expires_at <= ? THEN 'expired'
                            WHEN checkout_channel = 'roblox' AND
                                (rbx_state IS NULL OR rbx_state NOT IN ('new', 'snap', 'pending')) THEN 'check'
                            ELSE 'awaiting_payment'
                        END
                    ELSE 'check'
                END AS overview_state
                SQL, [now()]);

        // Query luar tetap memakai nama tabel model, dengan sumber yang dibatasi ke pemilik.
        return $model->newQuery()->fromSub($states, 'orders');
    }

    public function orderData(Order $order): array
    {
        $sandbox = $order->payment_mode === 'sandbox';
        $items = $order->items->map(static function ($item) use ($sandbox) {
            $name = (string) $item->product_name;
            if ($sandbox && str_starts_with($name, '[SANDBOX] ')) {
                $name = substr($name, strlen('[SANDBOX] '));
            }

            return ['name' => $name, 'quantity' => (int) $item->quantity];
        })->all();

        return [
            'code' => $order->order_code,
            'game' => $order->game?->name,
            'game_slug' => $order->game?->slug,
            'items' => $items,
            'total_amount' => (int) $order->total_amount,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'payment_mode' => $order->payment_mode ?? 'unclassified',
            'on_review' => $order->overview_state === 'on_review',
            'state' => $order->overview_state,
            'expires_at' => $order->expires_at?->copy()->setTimezone('Asia/Jakarta'),
            'created_at' => $order->created_at?->copy()->setTimezone('Asia/Jakarta'),
            'invoice_url' => match ($order->checkout_channel) {
                'roblox' => route('hrz.rbx.receipt', ['ref' => $order->order_code], false),
                'regular' => route('orders.show', ['orderCode' => $order->order_code], false),
                default => null,
            },
        ];
    }

}
