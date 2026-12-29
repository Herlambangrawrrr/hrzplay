<?php

namespace App\Services;

use App\Models\GuestInvoiceRecovery;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

final class GuestInvoiceRecoveryService
{
    /**
     * Issue a new recovery code for an eligible guest invoice.
     *
     * This result is for internal email delivery only.
     * Never serialize it into a browser response or flash it into a session.
     *
     * @return array{order_id: int, order_code: string, email: string, code: string}|null
     */
    public function issue(
        Request $request,
        string $orderCode,
        string $email
    ): ?array {
        if (!$this->takeAttempt('issue-ip', (string) $request->ip(), 10, 600)) {
            return null;
        }

        $identity = $this->normalizeIdentity($orderCode, $email);

        if ($identity === null) {
            return null;
        }

        [$orderCode, $email] = $identity;

        if (
            !$this->takeAttempt('issue-order', $orderCode, 3, 600) ||
            !$this->takeAttempt('issue-email', $email, 5, 600)
        ) {
            return null;
        }

        return DB::transaction(function () use ($orderCode, $email) {
            $order = $this->lockEligibleOrder($orderCode, $email);

            if ($order === null) {
                return null;
            }

            $recovery = $order->guestInvoiceRecovery()
                ->lockForUpdate()
                ->first();

            // Never create eligibility records from a public recovery request.
            if (!$recovery) {
                return null;
            }

            $now = now();

            if (
                $recovery->requested_at !== null &&
                $recovery->requested_at->gt(
                    $now->copy()->subSeconds(GuestInvoiceRecovery::RESEND_COOLDOWN_SECONDS)
                )
            ) {
                return null;
            }

            // Preserve leading zeroes; the code must remain a string.
            $length = GuestInvoiceRecovery::OTP_LENGTH;
            $code = str_pad(
                (string) random_int(0, (10 ** $length) - 1),
                $length,
                '0',
                STR_PAD_LEFT
            );

            // Every new code invalidates the previous code.
            $recovery->forceFill([
                'code_hash' => $this->codeHash($order, $email, $code),
                'attempts' => 0,
                'requested_at' => $now,
                'expires_at' => $now->copy()->addMinutes(
                    GuestInvoiceRecovery::OTP_EXPIRATION_MINUTES
                ),
            ])->saveOrFail();

            return [
                'order_id' => (int) $order->getKey(),
                'order_code' => (string) $order->order_code,
                'email' => (string) $order->customer_email,
                'code' => $code,
            ];
        }, 2);
    }

    /**
     * Verify and atomically consume a recovery code.
     *
     * A returned Order represents successful verification only.
     * The controller must explicitly grant invoice access after commit.
     */
    public function verify(
        Request $request,
        string $orderCode,
        string $email,
        string $code
    ): ?Order {
        if (!$this->takeAttempt('verify-ip', (string) $request->ip(), 30, 60)) {
            return null;
        }

        $identity = $this->normalizeIdentity($orderCode, $email);

        if ($identity === null) {
            return null;
        }

        [$orderCode, $email] = $identity;

        if (
            !preg_match('/\A[0-9]{' . GuestInvoiceRecovery::OTP_LENGTH . '}\z/', $code) ||
            !$this->takeAttempt('verify-order', $orderCode, 15, 600) ||
            !$this->takeAttempt('verify-email', $email, 20, 600)
        ) {
            return null;
        }

        return DB::transaction(function () use ($orderCode, $email, $code) {
            $order = $this->lockEligibleOrder($orderCode, $email);

            if ($order === null) {
                return null;
            }

            $recovery = $order->guestInvoiceRecovery()
                ->lockForUpdate()
                ->first();

            if (!$recovery || !$recovery->hasActiveCode()) {
                return null;
            }

            $expected = $this->codeHash($order, $email, $code);

            if (!hash_equals($recovery->code_hash, $expected)) {
                $attempts = $recovery->attempts + 1;

                $recovery->forceFill([
                    'attempts' => $attempts,
                ]);

                if ($attempts >= GuestInvoiceRecovery::MAX_ATTEMPTS) {
                    // Consume the code when the allowed attempts are exhausted.
                    $recovery->forceFill([
                        'code_hash' => null,
                        'expires_at' => null,
                    ]);
                }

                $recovery->saveOrFail();

                return null;
            }

            // Clear the accepted code before releasing the database locks.
            $recovery->forceFill([
                'code_hash' => null,
                'expires_at' => null,
                'attempts' => 0,
                'last_recovered_at' => now(),
            ])->saveOrFail();

            return $order;
        }, 2);
    }

    /**
     * Lock the order before its recovery record; keep this order consistent.
     */
    private function lockEligibleOrder(string $orderCode, string $email): ?Order
    {
        $order = Order::query()
            ->where('order_code', $orderCode)
            ->whereNull('user_id')
            ->lockForUpdate()
            ->first();

        if (
            !$order ||
            !in_array($order->checkout_channel, ['regular', 'roblox'], true) ||
            !is_string($order->customer_email) ||
            !hash_equals(
                mb_strtolower(trim($order->customer_email)),
                $email
            )
        ) {
            return null;
        }

        return $order;
    }

    /**
     * Validate before making any order lookup. Accept existing HRZ order formats.
     */
    private function normalizeIdentity(string $orderCode, string $email): ?array
    {
        $orderCode = strtoupper(trim($orderCode));
        $email = mb_strtolower(trim($email));

        if (
            !preg_match('/\A(?:HRZ[0-9]{12}[A-Z0-9]{6}|HRZR[SP][A-F0-9]{24})\z/', $orderCode) ||
            Validator::make(
                ['email' => $email],
                ['email' => ['bail', 'required', 'string', 'max:255', 'email']]
            )->fails()
        ) {
            return null;
        }

        return [$orderCode, $email];
    }

    private function codeHash(Order $order, string $email, string $code): string
    {
        // Bind the code to the specific order and its current contact email.
        return hash_hmac(
            'sha256',
            'hrz:guest-invoice:otp:v1:' . $order->getKey() . ':' . $email . ':' . $code,
            $this->secret()
        );
    }

    private function takeAttempt(
        string $action,
        string $identifier,
        int $limit,
        int $seconds
    ): bool {
        $key = 'hrz:guest-invoice:limit:' . $action . ':' . hash_hmac(
            'sha256',
            $identifier,
            $this->secret()
        );

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return false;
        }

        return RateLimiter::hit($key, $seconds) <= $limit;
    }

    private function secret(): string
    {
        $key = (string) config('app.key', '');

        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            $key = is_string($decoded) ? $decoded : '';
        }

        if (strlen($key) < 32) {
            throw new RuntimeException('Invoice recovery secret is not configured.');
        }

        // Domain separation from other APP_KEY uses.
        return hash_hmac('sha256', 'hrz:guest-invoice:secret:v1', $key, true);
    }

public function canDeliver(
    int $orderId,
    string $orderCode,
    string $email,
    string $code
): bool {
    $identity = $this->normalizeIdentity($orderCode, $email);

    if ($identity === null) {
        return false;
    }

    [$orderCode, $email] = $identity;

    if (!preg_match('/\A[0-9]{' . GuestInvoiceRecovery::OTP_LENGTH . '}\z/', $code)) {
        return false;
    }

    $order = Order::query()
        ->with('guestInvoiceRecovery')
        ->whereKey($orderId)
        ->where('order_code', $orderCode)
        ->whereNull('user_id')
        ->first();

    if (
        !$order ||
        !in_array($order->checkout_channel, ['regular', 'roblox'], true) ||
        !is_string($order->customer_email) ||
        !hash_equals(
            mb_strtolower(trim($order->customer_email)),
            $email
        )
    ) {
        return false;
    }

    $recovery = $order->guestInvoiceRecovery;

    return $recovery !== null
        && $recovery->hasActiveCode()
        && hash_equals(
            $recovery->code_hash,
            $this->codeHash($order, $email, $code)
        );
}


}
