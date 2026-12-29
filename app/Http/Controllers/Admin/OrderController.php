<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    private const TRANSITIONS = [
        'pending' => [
            'processing' => 'Mulai Proses',
            'cancelled' => 'Batalkan Pesanan',
        ],
        'processing' => [
            'completed' => 'Selesaikan Pesanan',
            'cancelled' => 'Batalkan Pesanan',
        ],
    ];

    public function index(Request $request)
    {
        $statusOptions = [
            'pending' => 'Menunggu',
            'processing' => 'Diproses',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'failed' => 'Gagal',
        ];

        $paymentOptions = [
            'unpaid' => 'Belum Dibayar',
            'paid' => 'Sudah Dibayar',
            'failed' => 'Pembayaran Gagal',
            'refunded' => 'Dikembalikan',
        ];

        $query = Order::query()->with([
            'game',
            'items',
            'payments' => fn ($paymentQuery) => $paymentQuery->orderByDesc('id'),
        ]);

        $keyword = $request->input('search');

        if (is_string($keyword) && trim($keyword) !== '') {
            $keyword = trim($keyword);

            $query->where(function ($q) use ($keyword) {
                $q->where('order_code', 'like', "%{$keyword}%")
                    ->orWhere('customer_email', 'like', "%{$keyword}%")
                    ->orWhere('game_user_id', 'like', "%{$keyword}%")
                    ->orWhere('game_zone_id', 'like', "%{$keyword}%")
                    ->orWhereHas('game', function ($gameQuery) use ($keyword) {
                        $gameQuery->where('name', 'like', "%{$keyword}%");
                    })
                    ->orWhereHas('items', function ($itemQuery) use ($keyword) {
                        $itemQuery->where('product_name', 'like', "%{$keyword}%");
                    });
            });
        }

        $status = $request->input('status');

        if (is_string($status) && isset($statusOptions[$status])) {
            $query->where('status', $status);
        }

        $paymentStatus = $request->input('payment_status');

        if (is_string($paymentStatus) && isset($paymentOptions[$paymentStatus])) {
            $query->where('payment_status', $paymentStatus);
        }

        // These filters are available to the admin UI without changing its markup.
        $paymentMode = $request->query('payment_mode');

        if (in_array($paymentMode, ['sandbox', 'production'], true)) {
            $query->where('payment_mode', $paymentMode);
        } elseif ($paymentMode === 'unclassified') {
            $query->whereNull('payment_mode');
        }

        $checkoutChannel = $request->query('checkout_channel');

        if (in_array($checkoutChannel, ['regular', 'roblox'], true)) {
            $query->where('checkout_channel', $checkoutChannel);
        }

        $orders = $query
            ->latest()
            ->paginate(12)
            ->withQueryString();

        // Preserve the existing global summary (including sandbox and legacy).
        $summaryRow = DB::table('orders')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END), 0) AS processing")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled")
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'unpaid' THEN 1 ELSE 0 END), 0) AS unpaid")
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END), 0) AS paid")
            ->first();

        $summary = array_map('intval', (array) $summaryRow);

        return view('admin.orders.index', compact(
            'orders',
            'summary',
            'statusOptions',
            'paymentOptions'
        ));
    }

    public function show(Order $order)
    {
        $order->load([
            'game',
            'items',
            'payments' => fn ($paymentQuery) => $paymentQuery->orderByDesc('id'),
            'activities.user',
        ]);

        $statusLabels = [
            'pending' => 'Menunggu',
            'processing' => 'Diproses',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'failed' => 'Gagal',
        ];

        $robloxPayment = $this->robloxPayment($order);

        // The update endpoint independently checks every transition again.
        $availableTransitions = array_filter(
            self::TRANSITIONS[$order->status] ?? [],
            fn ($label, $status) => $this->transitionError(
                $order,
                $status,
                $order->payments,
                $robloxPayment
            ) === null,
            ARRAY_FILTER_USE_BOTH
        );

        $manualPaymentError = $this->manualPaymentError(
            $order,
            $order->payments,
            $robloxPayment
        );

        $canConfirmManualPayment = $manualPaymentError === null;

        return view('admin.orders.show', compact(
            'order',
            'statusLabels',
            'availableTransitions',
            'robloxPayment',
            'canConfirmManualPayment',
            'manualPaymentError'
        ));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:processing,completed,cancelled'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $result = DB::transaction(function () use ($request, $order, $validated) {
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            // Read gateway rows only after the order lock is acquired.
            // Do not take child row locks in reverse order of the webhooks.
            $payments = $lockedOrder->payments()->get();
            $robloxPayment = $this->robloxPayment($lockedOrder);

            $currentStatus = $lockedOrder->status;
            $newStatus = $validated['status'];

            $error = $this->transitionError(
                $lockedOrder,
                $newStatus,
                $payments,
                $robloxPayment
            );

            if ($error !== null) {
                return $error;
            }

            $lockedOrder->status = $newStatus;
            $lockedOrder->saveOrFail();

            OrderActivity::create([
                'order_id' => $lockedOrder->id,
                'user_id' => $request->user()->getAuthIdentifier(),
                'event' => 'status_changed',
                'from_value' => $currentStatus,
                'to_value' => $newStatus,
                'note' => $validated['note'] ?? null,
            ]);

            return null;
        }, 2);

        if ($result !== null) {
            return back()->withErrors(['status' => $result]);
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Status pesanan berhasil diperbarui.');
    }

    /**
     * Manual confirmation is only for truly manual regular orders.
     */
    public function confirmPayment(Request $request, Order $order)
    {
        $validated = $request->validate([
            'confirmation' => ['required', 'accepted'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $result = DB::transaction(function () use ($request, $order, $validated) {
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $error = $this->manualPaymentError(
                $lockedOrder,
                $lockedOrder->payments()->get(),
                $this->robloxPayment($lockedOrder)
            );

            if ($error !== null) {
                return $error;
            }

            $lockedOrder->payment_status = 'paid';
            $lockedOrder->paid_at = now();
            $lockedOrder->saveOrFail();

            OrderActivity::create([
                'order_id' => $lockedOrder->id,
                'user_id' => $request->user()->getAuthIdentifier(),
                'event' => 'payment_confirmed',
                'from_value' => 'unpaid',
                'to_value' => 'paid',
                'note' => (app()->environment('production')
                    ? '[HRZ-MANUAL:LIVE] '
                    : '[HRZ-MANUAL:SIMULATION] ')
                    . ($validated['note'] ?? 'Pembayaran dikonfirmasi secara manual oleh administrator.'),
            ]);

            return null;
        }, 2);

        if ($result !== null) {
            return back()->withErrors(['payment' => $result]);
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Pembayaran berhasil dikonfirmasi.');
    }

    /**
     * Read only gateway metadata required by admin rules.
     * Do not expose the encrypted Snap token or customer phone.
     */
    private function robloxPayment(Order $order): ?object
    {
        return DB::table('hrz_roblox_checkouts')
            ->where('order_id', $order->id)
            ->first([
                'order_id',
                'reference',
                'mode',
                'state',
                'transaction_id',
                'payment_type',
                'total',
                'expires_at',
            ]);
    }

    private function metadataError(Order $order, ?object $roblox): ?string
    {
        if (!in_array($order->checkout_channel, ['regular', 'roblox'], true)) {
            return 'Kanal checkout tidak diketahui. Lakukan rekonsiliasi terlebih dahulu.';
        }

        if (!in_array($order->payment_mode, [null, 'sandbox', 'production'], true)) {
            return 'Mode pembayaran tidak diketahui. Lakukan rekonsiliasi terlebih dahulu.';
        }

        if ($order->checkout_channel === 'roblox') {
            if (
                !$roblox ||
                $roblox->reference !== $order->order_code ||
                !in_array($roblox->mode, ['sandbox', 'production'], true) ||
                $roblox->mode !== $order->payment_mode ||
                (int) $roblox->total !== (int) $order->total_amount
            ) {
                return 'Metadata pembayaran Roblox tidak sesuai. Lakukan rekonsiliasi terlebih dahulu.';
            }
        } elseif ($roblox !== null) {
            return 'Pesanan memiliki data checkout Roblox yang belum tersinkronisasi.';
        }

        return null;
    }

    private function manualPaymentError(
        Order $order,
        Collection $payments,
        ?object $roblox
    ): ?string {
        if ($order->payment_status !== 'unpaid') {
            return 'Status pembayaran pesanan ini bukan belum dibayar.';
        }

        if ($order->status !== 'pending') {
            return 'Konfirmasi pembayaran hanya tersedia untuk pesanan yang masih menunggu.';
        }

        if (($error = $this->metadataError($order, $roblox)) !== null) {
            return $error;
        }

        if ($order->activities()->where('event', 'payment_review_required')->exists()) {
            return 'Pembayaran memerlukan rekonsiliasi terlebih dahulu.';
        }

        if ($order->checkout_channel === 'roblox' || $roblox !== null) {
            return 'Pembayaran Roblox wajib dikonfirmasi melalui status gateway yang terverifikasi.';
        }

        // A failed local attempt can still represent an uncertain gateway result.
        if ($order->payment_mode !== null || $payments->isNotEmpty()) {
            return 'Pesanan terkait percobaan pembayaran gateway. Lakukan rekonsiliasi; jangan konfirmasi manual.';
        }

        return null;
    }

    private function transitionError(
        Order $order,
        string $newStatus,
        Collection $payments,
        ?object $roblox
    ): ?string {
        if (!isset(self::TRANSITIONS[$order->status][$newStatus])) {
            return 'Perubahan status tidak diizinkan.';
        }

        // A recorded reconciliation hold must be resolved outside normal status updates.
        if ($order->activities()->where('event', 'payment_review_required')->exists()) {
            return 'Pembayaran memerlukan peninjauan administrator sebelum status diubah.';
        }

        if (($error = $this->metadataError($order, $roblox)) !== null) {
            return $error;
        }

        if (in_array($newStatus, ['processing', 'completed'], true)) {
            return $this->fulfillmentError($order, $payments, $roblox);
        }

        return $this->cancellationError($order, $payments, $roblox);
    }

    private function fulfillmentError(
        Order $order,
        Collection $payments,
        ?object $roblox
    ): ?string {
        if ($order->payment_status !== 'paid' || $order->paid_at === null) {
            return 'Pembayaran belum dikonfirmasi. Pesanan belum dapat diproses.';
        }

        // Only local/testing may simulate sandbox fulfillment statuses.
        if ($order->payment_mode === 'sandbox' && !app()->environment('local', 'testing')) {
            return 'Pesanan Sandbox tidak dapat diproses atau diselesaikan di lingkungan ini.';
        }

        if ($roblox !== null) {
            if (
                $payments->isNotEmpty() ||
                $roblox->state !== 'paid' ||
                !is_string($roblox->transaction_id) ||
                $roblox->transaction_id === ''
            ) {
                return 'Status gateway Roblox memerlukan sinkronisasi atau rekonsiliasi.';
            }

            return null;
        }

        // Manual regular orders intentionally have no gateway record or mode.
        if ($payments->isEmpty()) {
            if ($order->payment_mode !== null) {
                return 'Pesanan tidak memiliki catatan pembayaran gateway yang sesuai.';
            }

            if (app()->environment('local', 'testing')) {
                return null;
            }

            // Do not infer a real manual payment from unclassified historical data.
            $confirmedLive = app()->environment('production')
                && $order->activities()
                    ->where('event', 'payment_confirmed')
                    ->where('to_value', 'paid')
                    ->where('note', 'like', '[HRZ-MANUAL:LIVE] %')
                    ->whereNotNull('user_id')
                    ->exists();

            return $confirmedLive
                ? null
                : 'Pembayaran manual historis atau simulasi harus direkonsiliasi sebelum diproses.';
        }

        // The regular gateway is designed for one verified attempt per invoice.
        if (
            !in_array($order->payment_mode, ['sandbox', 'production'], true) ||
            $payments->count() !== 1
        ) {
            return 'Riwayat mode atau percobaan pembayaran memerlukan rekonsiliasi.';
        }

        $payment = $payments->first();

        if (
            $payment->gateway !== 'midtrans' ||
            $payment->status !== 'paid' ||
            $payment->paid_at === null ||
            !is_string($payment->gateway_transaction_id) ||
            $payment->gateway_transaction_id === '' ||
            (int) $payment->gross_amount !== (int) $order->total_amount
        ) {
            return 'Data pembayaran gateway belum sesuai. Pesanan belum dapat diproses.';
        }

        return null;
    }

    private function cancellationError(
        Order $order,
        Collection $payments,
        ?object $roblox
    ): ?string {
        if ($order->payment_status === 'paid') {
            return 'Pesanan sudah dibayar. Selesaikan prosedur refund terlebih dahulu.';
        }

        if (!in_array($order->payment_status, ['unpaid', 'failed', 'refunded'], true)) {
            return 'Status pembayaran memerlukan peninjauan sebelum pembatalan.';
        }

        if ($roblox !== null) {
            if (
                $payments->isNotEmpty() ||
                !in_array($roblox->state, ['deny', 'cancel', 'expire', 'refunded'], true) ||
                !is_string($roblox->transaction_id) ||
                $roblox->transaction_id === '' ||
                ($roblox->state === 'refunded' && $order->payment_status !== 'refunded')
            ) {
                return 'Checkout Roblox belum memiliki status gateway final yang sesuai. Jangan batalkan secara manual.';
            }

            return null;
        }

        if ($payments->isEmpty()) {
            return null;
        }

        if (
            !in_array($order->payment_mode, ['sandbox', 'production'], true) ||
            $payments->count() !== 1
        ) {
            return 'Riwayat pembayaran perlu direkonsiliasi sebelum pembatalan.';
        }

        $payment = $payments->first();

        if (
            $payment->gateway !== 'midtrans' ||
            !in_array($payment->status, ['failed', 'expired', 'cancelled', 'refunded'], true) ||
            !is_string($payment->gateway_transaction_id) ||
            $payment->gateway_transaction_id === '' ||
            (int) $payment->gross_amount !== (int) $order->total_amount ||
            ($payment->status === 'refunded' && $order->payment_status !== 'refunded')
        ) {
            return 'Status gateway masih aktif atau belum diketahui. Selesaikan rekonsiliasi terlebih dahulu.';
        }

        return null;
    }
}
