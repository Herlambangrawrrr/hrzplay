<?php

namespace App\Jobs;

use App\Services\GuestInvoiceRecoveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

final class SendGuestInvoiceOtp implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public int $backoff = 15;

    public int $timeout = 30;

    public bool $failOnTimeout = true;

    public function __construct(
        private int $orderId,
        private string $orderCode,
        private string $email,
        private string $code
    ) {
        $this->onConnection('database');
        $this->onQueue('default');
        $this->afterCommit();
    }

    public function handle(
        GuestInvoiceRecoveryService $recovery
    ): void {
        try {
            if (!$recovery->canDeliver(
                $this->orderId,
                $this->orderCode,
                $this->email,
                $this->code
            )) {
                return;
            }

            $mailer = config('mail.default');

            if (!is_string($mailer) || $mailer === '') {
                throw new RuntimeException('Mailer belum dikonfigurasi.');
            }

            $transport = config(
                'mail.mailers.' . $mailer . '.transport'
            );

            // Hindari OTP tersimpan dalam log email.
            if (!in_array($transport, [
                'smtp',
                'sendmail',
                'ses',
                'ses-v2',
                'mailgun',
                'postmark',
                'resend',
            ], true)) {
                throw new RuntimeException('Transport email tidak diizinkan.');
            }

            $body = implode("\n", [
                'Halo,',
                '',
                'Berikut kode verifikasi untuk membuka kembali invoice HRZPLAY.',
                '',
                'Kode pesanan: ' . $this->orderCode,
                'Kode verifikasi: ' . $this->code,
                '',
                'Kode berlaku maksimal 10 menit sejak permintaan dibuat.',
                'Jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku sebagai admin HRZPLAY.',
                '',
                'Jika kamu tidak meminta kode ini, abaikan email tersebut.',
                '',
                'Terima kasih,',
                'HRZPLAY',
            ]);

            Mail::mailer($mailer)->raw(
                $body,
                function ($message) {
                    $message->to($this->email)
                        ->subject('Kode Verifikasi Invoice HRZPLAY');
                }
            );

        } catch (Throwable $exception) {
            // Jangan menyimpan OTP, isi email, atau kredensial SMTP dalam log.
            Log::warning('HRZPLAY gagal mengirim OTP invoice.', [
                'order_id' => $this->orderId,
                'type' => $exception::class,
            ]);

            throw new RuntimeException(
                'Pengiriman OTP invoice gagal.'
            );
        }
    }
}
