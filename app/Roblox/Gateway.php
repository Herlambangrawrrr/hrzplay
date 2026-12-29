<?php

namespace App\Roblox;

use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use App\Services\PaymentReviewService;
use RuntimeException;

final class Gateway
{
    public function mode(): string
    {
        return (string) config('hrz_roblox.mode');
    }

    public function key(string $name): string
    {
        return trim((string) config('hrz_roblox.'.$this->mode().'.'.$name));
    }

    public function origin(): string
    {
        return rtrim((string) config('hrz_roblox.public_url'), '/');
    }

    public function ready(): bool
    {
        $url = $this->origin();
        if ($url && (! filter_var($url, FILTER_VALIDATE_URL) ||
            ! preg_match('~^https://[a-z0-9.-]+\.[a-z]{2,}$~iD', $url) || $this->key('signature') === '')) {
            return false;
        }

        return match ($this->mode()) {
            'sandbox' => str_starts_with($this->key('server'), 'SB-Mid-server-')
                && str_starts_with($this->key('client'), 'SB-Mid-client-'),
            'production' => app()->environment('production') && config('app.debug') === false
                && config('hrz_roblox.live_approved') === true && $url !== ''
                && $url === rtrim((string) config('app.url'), '/')
                && str_starts_with($this->key('server'), 'Mid-server-')
                && str_starts_with($this->key('client'), 'Mid-client-'),
            default => false,
        };
    }

    public function js(): string
    {
        return $this->host('app').'/snap/snap.js';
    }

    private function host(string $sub): string
    {
        return 'https://'.$sub.($this->mode() === 'production' ? '' : '.sandbox').'.midtrans.com';
    }

    private function http(object $row): PendingRequest
    {
        if (! $this->ready() || $row->mode !== $this->mode()) {
            throw new RuntimeException('Konfigurasi Midtrans belum sesuai.');
        }

        return Http::acceptJson()->asJson()->withBasicAuth($this->key('server'), '')
            ->withoutRedirecting()->connectTimeout(3)->timeout(8);
    }

    public function token(string $ref): string
    {
        // Kunci satu invoice saat membuat token. Order ID tetap sama jika koneksi terputus.
        return DB::transaction(function () use ($ref) {
            $row = DB::table('hrz_roblox_checkouts')->where('reference', $ref)->lockForUpdate()->firstOrFail();
            $order = DB::table('orders')->where('id', $row->order_id)->lockForUpdate()->firstOrFail();
            abort_unless($order->status === 'pending' && $order->payment_status === 'unpaid'
                && (float) $order->total_amount === (float) $row->total && $order->order_code === $ref
                && in_array($row->state, ['new', 'snap', 'pending'], true)
                && Carbon::parse($row->expires_at)->isFuture(), 409);
                abort_if(
                    PaymentReviewService::isHeld((int) $order->id),
                        409,
                            'Pembayaran sedang ditinjau oleh HRZPLAY.'
                );
            $http = $this->http($row);
            if ($row->snap_token) {
                return Crypt::decryptString($row->snap_token);
            }
            $body = [
                'transaction_details' => ['order_id' => $ref, 'gross_amount' => (int) $row->total],
                'item_details' => [[
                    'id' => 'HRZ-RBX-'.$row->robux, 'name' => 'Roblox '.$row->robux.' Robux',
                    'price' => (int) $row->total, 'quantity' => 1,
                ]],
                'customer_details' => ['email' => $order->customer_email],
                'credit_card' => ['secure' => true],
                'expiry' => ['start_time' => Carbon::parse($row->created_at)->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                    'unit' => 'minutes', 'duration' => 60],
            ];
            if (! empty($row->contact_phone)) {
                $body['customer_details']['phone'] = Crypt::decryptString($row->contact_phone);
            }
            if ($this->origin()) {
                $http->withHeaders(['X-Override-Notification' => $this->origin().route('hrz.rbx.notify', [], false)]);
                $body['callbacks'] = ['finish' => $this->origin().route('hrz.rbx.receipt', $ref, false)];
            }
            $response = $http->post($this->host('app').'/snap/v1/transactions', $body);
            $token = $response->json('token');
            if (! $response->successful() || ! is_string($token) || $token === '') {
                throw new RuntimeException('Snap belum memberikan token.');
            }
            DB::table('hrz_roblox_checkouts')->where('id', $row->id)->update([
                'snap_token' => Crypt::encryptString($token), 'state' => 'snap', 'updated_at' => now(),
            ]);

            return $token;
        });
    }

    public function verify(array $data): void
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $k) {
            abort_unless(is_string($data[$k] ?? null) && $data[$k] !== '', 400);
        }
        $secret = $this->key('signature');
        abort_if(! $this->ready() || $secret === '', 503);
        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$secret);
        abort_unless(hash_equals($expected, $data['signature_key']), 403);
    }

    public function check(object $row): void
    {
        // Notifikasi dan browser hanya memicu pemeriksaan. Status diambil langsung dari Midtrans.
        $response = $this->http($row)->get($this->host('api').'/v2/'.$row->reference.'/status');
        if ($response->status() === 404 || (string) $response->json('status_code') === '404') {
            throw new RuntimeException('Transaksi belum terlihat di Midtrans.');
        }
        $r = $response->json();
        if (! $response->successful() || ! is_array($r)) {
            throw new RuntimeException('Midtrans belum merespons.');
        }
        abort_unless(($r['order_id'] ?? '') === $row->reference && ($r['currency'] ?? 'IDR') === 'IDR'
            && preg_match('/^'.(int) $row->total.'(?:\.0{1,2})?$/D', (string) ($r['gross_amount'] ?? '')), 422);
        $txn = (string) ($r['transaction_id'] ?? '');
        $state = (string) ($r['transaction_status'] ?? '');
        $fraud = strtolower((string) ($r['fraud_status'] ?? ''));
        $success = (string) ($r['status_code'] ?? '') === '200' && $txn !== ''
            && (($state === 'settlement' && ($fraud === 'accept' || ! isset($r['fraud_status'])))
                || ($state === 'capture' && $fraud === 'accept'));

$next = match (true) {
    $success => 'paid',

    $state === 'refund' => 'refunded',

    in_array($state, [
        'chargeback',
        'partial_refund',
        'partial_chargeback',
    ], true) => 'review',

    $state === 'authorize' => 'pending',

    in_array($state, [
        'pending',
        'cancel',
        'deny',
        'expire',
    ], true) => $state,

    default => 'review',
};

        DB::transaction(function () use ($row, $next, $r, $txn, $state) {
            $locked = DB::table('hrz_roblox_checkouts')->where('id', $row->id)->lockForUpdate()->firstOrFail();
            $order = DB::table('orders')->where('id', $row->order_id)->lockForUpdate()->firstOrFail();
            abort_unless($order->order_code === $row->reference && (float) $order->total_amount === (float) $row->total, 422);

if (
    $locked->transaction_id &&
    $locked->transaction_id !== $txn
) {
    PaymentReviewService::hold(
        (int) $order->id,
        'roblox',
        $row->reference,
        'transaction_identity_mismatch'
    );

    return;
}

if ($next === 'review') {
    PaymentReviewService::hold(
        (int) $order->id,
        'roblox',
        $row->reference,
        PaymentReviewService::reasonForStatus($state)
    );
}

            if ($locked->state === 'refunded' || $order->payment_status === 'refunded') {
                return;
            }
            if ($locked->state === 'paid' || $order->payment_status === 'paid') {
                if (! in_array($next, ['refunded', 'review'], true)) {
                    return;
                }
                abort_if($locked->transaction_id && $locked->transaction_id !== $txn, 422);
            }
            if (in_array($locked->state, ['cancel', 'deny', 'expire'], true) && $next === 'pending') {
                return;
            }
            if ($next === $locked->state && $txn === $locked->transaction_id) {
                return;
            }
            DB::table('hrz_roblox_checkouts')->where('id', $row->id)->update([
                'state' => $next, 'transaction_id' => $txn ?: $locked->transaction_id,
                'payment_type' => $r['payment_type'] ?? null, 'updated_at' => now(),
            ]);
            $payment = match ($next) {
                'paid','refunded' => $next,
                'deny','expire','cancel' => 'failed',
                default => null,
            };
            if (! $payment || $payment === $order->payment_status) {
                return;
            }
            $update = ['payment_status' => $payment, 'updated_at' => now()];
            if ($payment === 'paid') {
                $timestamp = $r['settlement_time'] ?? $r['transaction_time'] ?? null;
                $update['paid_at'] = $timestamp ? Carbon::parse($timestamp, 'Asia/Jakarta')->setTimezone(config('app.timezone')) : now();
            }
            // Lunas dan pengiriman Robux adalah dua status terpisah.
            DB::table('orders')->where('id', $row->order_id)->update($update);
            if (in_array($payment, ['paid', 'refunded'], true) && Schema::hasTable('order_activities')) {
                DB::table('order_activities')->insert(array_intersect_key([
                    'order_id' => $row->order_id, 'user_id' => null,
                    'event' => $payment === 'paid' ? 'payment_confirmed' : 'payment_refunded',
                    'from_value' => $order->payment_status, 'to_value' => $payment,
                    'note' => 'Roblox / Midtrans '.$row->mode.' / '.$row->reference.' / '.$txn,
                    'created_at' => now(), 'updated_at' => now(),
                ], array_flip(Schema::getColumnListing('order_activities'))));
            }
        });
    }
}
