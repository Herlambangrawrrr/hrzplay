<?php

namespace App\Services;

use App\Models\Order;
use App\Services\Account\SessionRegistry;
use Illuminate\Http\Request;
use LogicException;

final class OrderAccessService
{
    private const SESSION_PREFIX = 'hrz.order_access.';

    /**
     * Memberikan akses invoice kepada guest
     * setelah pesanan berhasil disimpan.
     */
    public function grantGuestAccess(
        Request $request,
        Order $order
    ): void {
        if (
            !$order->exists ||
            $order->user_id !== null ||
            $request->user() !== null ||
            !$request->hasSession()
        ) {
            throw new LogicException(
                'Guest order access cannot be granted.'
            );
        }

        $request->session()->put(
            $this->sessionKey($order),
            (string) $order->order_code
        );
    }

    /**
     * Memeriksa hak akses terhadap pesanan.
     */
    public function canAccess(
        Request $request,
        Order $order
    ): bool {
        if (!$order->exists) {
            return false;
        }

        $user = $request->user();

        // Pesanan milik pengguna terdaftar.
        if ($order->user_id !== null) {
            return $user !== null &&
                (string) $user->getAuthIdentifier() ===
                (string) $order->user_id;
        }

        // Pesanan guest membutuhkan akses dari sesi pembelian.
        if (!$request->hasSession()) {
            return false;
        }

        $grantedCode = $request->session()->get(
            $this->sessionKey($order)
        );

        return is_string($grantedCode) &&
            hash_equals(
                (string) $order->order_code,
                $grantedCode
            );
    }

    /**
     * Menghentikan permintaan jika akses tidak diizinkan.
     */
    public function authorize(
        Request $request,
        Order $order
    ): void {
        abort_unless(
            $this->canAccess($request, $order),
            404
        );
    }

    /**
     * Identitas akses pesanan dalam session.
     */
    private function sessionKey(Order $order): string
    {
        return self::SESSION_PREFIX . $order->getKey();
    }


/**
 * Grant access only after successful OTP verification.
 */
public function grantRecoveredGuestAccess(
    Request $request,
    Order $order
): void {
    if (!$request->hasSession() || !$order->exists) {
        throw new LogicException(
            'Invoice recovery session is unavailable.'
        );
    }

    $eligibleOrder = Order::query()
        ->whereKey($order->getKey())
        ->where('order_code', $order->order_code)
        ->whereNull('user_id')
        ->whereHas('guestInvoiceRecovery')
        ->firstOrFail();

    // Rotate the session ID when granting recovered access.
    if (!SessionRegistry::rotateForRecovery($request)) {
        throw new LogicException(
            'Invoice recovery session could not be regenerated.'
        );
    }

    $request->session()->put(
        $this->sessionKey($eligibleOrder),
        (string) $eligibleOrder->order_code
    );
}

}
