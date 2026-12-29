<?php

namespace App\Http\Controllers;

use App\Jobs\SendGuestInvoiceOtp;
use App\Services\GuestInvoiceRecoveryService;
use App\Services\OrderAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

final class GuestInvoiceRecoveryController extends Controller
{
    private const REQUEST_MESSAGE =
        'Jika data pesanan sesuai, kode verifikasi akan dikirim ke email kontak. Periksa juga folder spam.';

    private const VERIFY_ERROR =
        'Kode verifikasi atau data pesanan tidak valid, sudah digunakan, atau kedaluwarsa.';

    public function __construct(
        private GuestInvoiceRecoveryService $recovery,
        private OrderAccessService $orderAccess
    ) {}

    /**
     * Always acknowledge recovery requests without disclosing invoice existence.
     */
    public function requestCode(Request $request): JsonResponse
    {
        $data = $this->fields($request);

        if ($data !== null) {
            try {
                $delivery = $this->recovery->issue(
                    $request,
                    $data['order_code'],
                    $data['email']
                );

                if ($delivery !== null) {
                    SendGuestInvoiceOtp::dispatch(
                        $delivery['order_id'],
                        $delivery['order_code'],
                        $delivery['email'],
                        $delivery['code']
                    );
                }
            } catch (Throwable $exception) {
                // Do not record OTPs, email addresses or raw exception messages.
                Log::warning('HRZPLAY invoice recovery request could not be processed.', [
                    'type' => $exception::class,
                ]);
            }
        }

        return $this->reply([
            'message' => self::REQUEST_MESSAGE,
        ], 202);
    }

    /**
     * Grant access only after a valid OTP has been atomically consumed.
     */
    public function verifyCode(Request $request): JsonResponse
    {
        $data = $this->fields($request, true);

        if ($data === null || !$request->hasSession()) {
            return $this->reply(['message' => self::VERIFY_ERROR], 422);
        }

        try {
            $order = $this->recovery->verify(
                $request,
                $data['order_code'],
                $data['email'],
                $data['code']
            );

            if ($order === null) {
                return $this->reply(['message' => self::VERIFY_ERROR], 422);
            }

            // Generate the destination from the verified order, not user input.
            $url = match ($order->checkout_channel) {
                'roblox' => route('hrz.rbx.receipt', [
                    'ref' => $order->order_code,
                ], false),
                'regular' => route('orders.show', [
                    'orderCode' => $order->order_code,
                ], false),
                default => null,
            };

            if ($url === null) {
                return $this->reply(['message' => self::VERIFY_ERROR], 422);
            }

            $this->orderAccess->grantRecoveredGuestAccess($request, $order);

            return $this->reply([
                'success' => true,
                'message' => 'Invoice berhasil dipulihkan.',
                'url' => $url,
            ]);
        } catch (Throwable $exception) {
            Log::warning('HRZPLAY invoice recovery verification could not be processed.', [
                'type' => $exception::class,
            ]);

            return $this->reply(['message' => self::VERIFY_ERROR], 422);
        }
    }

    /**
     * Read body fields only. Never accept an OTP from URL query parameters.
     * Avoid redirect validation that may flash submitted values to a session.
     */
    private function fields(Request $request, bool $verify = false): ?array
    {
        $body = $request->isJson()
            ? $request->json()->all()
            : $request->request->all();

        $orderCode = $body['order_code'] ?? null;
        $email = $body['email'] ?? null;
        $code = $body['code'] ?? null;

        if (
            !is_string($orderCode) ||
            strlen($orderCode) > 50 ||
            !is_string($email) ||
            strlen($email) > 1020
        ) {
            return null;
        }

        $data = [
            'order_code' => $orderCode,
            'email' => $email,
        ];

        if ($verify) {
            if (!is_string($code) || !preg_match('/\A[0-9]{8}\z/', $code)) {
                return null;
            }

            $data['code'] = $code;
        }

        return $data;
    }

    private function reply(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
