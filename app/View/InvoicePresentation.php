<?php

declare(strict_types=1);

namespace App\View;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use stdClass;

/**
 * Read-only presentation of orders already authorized by the two controllers.
 * No model/checkout serialization, database reads or gateway calls.
 */
final class InvoicePresentation
{
    private const METHODS = [
        'qris' => 'QRIS', 'gopay' => 'GoPay', 'shopeepay' => 'ShopeePay',
        'bank_transfer' => 'Virtual Account', 'echannel' => 'Mandiri Bill',
        'cstore' => 'Gerai retail', 'akulaku' => 'Akulaku', 'kredivo' => 'Kredivo',
    ];

    public static function regular(Order $order, bool $underReview): stdClass
    {
        $game = $order->game;
        $type = trim((string) $game?->id_type);
        $target = preg_split('/\s+dan\s+/iu', $type, 2)[0] ?: 'User ID';
        $latest = $order->payments->first();
        $gateway = $order->payments->where('gateway', 'midtrans');
        $attempt = $gateway->first();
        $mode = config('services.midtrans.is_production', false) ? 'production' : 'sandbox';
        $modeMatches = $order->payment_mode === null ? $attempt === null : $order->payment_mode === $mode;
        $email = trim((string) $order->customer_email);
        $at = strrpos($email, '@');
        $deadline = self::date($order->expires_at);
        $state = self::state($order, $underReview, $deadline);
        // Only offer a retry if the existing attempt can plausibly be resumed.
        // Redirect validation and all payment decisions remain with the backend.
        $reusable = !$attempt || ($gateway->count() === 1 && $attempt->status === 'pending'
            && filled($attempt->snap_token) && filled($attempt->redirect_url)
            && (int) $attempt->gross_amount === (int) $order->total_amount
            && (!$attempt->expires_at || $attempt->expires_at->isFuture()));
        $pay = $state === 'awaiting_payment' && $email !== '' && $modeMatches && $reusable
            && $order->total_amount > 0;
        $lines = [];
        foreach ($order->items as $item) {
            $lines[] = [
                'name' => $item->product_name ?: 'Top up',
                'units' => trim(number_format((int) $item->amount, 0, ',', '.').' '.$item->unit),
                'quantity' => (int) $item->quantity,
                'amount' => (int) $item->subtotal,
            ];
        }

        return self::build($order, $state, $deadline, [
            'roblox' => false, 'sandbox' => ($order->payment_mode ?? $mode) === 'sandbox',
            'game' => $game?->name ?: 'Game', 'slug' => $game?->slug,
            'target' => $target, 'account' => $order->game_user_id,
            'secondary' => str_contains(strtolower($type), 'server') ? 'Server ID' : 'Zone ID',
            'secondaryValue' => $order->game_zone_id,
            'email' => $email, 'mask' => $at ? Str::substr($email, 0, 1).'•••'.substr($email, $at) : '•••',
            'items' => $lines, 'subtotal' => $lines ? (int) $order->items->sum('subtotal') : null,
            'total' => (int) $order->total_amount, 'voucher' => false,
            'paidAt' => self::date($order->paid_at ?? $latest?->paid_at),
            'method' => self::method($latest?->payment_type),
            'reference' => $latest?->gateway_order_id,
            'attempt' => $latest ? self::paymentLabel((string) $latest->status) : null,
            'pay' => $pay, 'sync' => false, 'resume' => $attempt !== null,
        ]);
    }

    public static function roblox(object $order, object $row, bool $underReview, bool $canPay, bool $ready): stdClass
    {
        $deadline = self::date($row->expires_at);
        $state = self::state($order, $underReview, $deadline, (string) $row->state);
        $total = (int) $row->total;
        $units = number_format((int) $row->robux, 0, ',', '.').' Robux';
        $choice = config('hrz_robux.methods.'.($row->payment_choice ?? 'all'), ['Semua metode', []]);

        return self::build($order, $state, $deadline, [
            'roblox' => true, 'sandbox' => $row->mode === 'sandbox',
            'game' => 'Roblox', 'slug' => 'roblox',
            'target' => 'Username', 'account' => '@'.$order->game_user_id,
            'secondary' => 'ID Roblox', 'secondaryValue' => $row->profile_id,
            'email' => '', 'mask' => '',
            'items' => [['name' => $units, 'units' => $units, 'quantity' => 1, 'amount' => $total]],
            'subtotal' => $row->regular > $total ? (int) $row->regular : $total,
            'total' => $total, 'voucher' => !empty($row->used_voucher),
            'paidAt' => self::date($order->paid_at ?? null),
            'method' => self::method($row->payment_type ?? null),
            'reference' => null, 'attempt' => null,
            'pay' => $canPay && $ready && $state === 'awaiting_payment'
                && $total === (int) $order->total_amount && $total > 0,
            'sync' => $ready && !in_array($order->payment_status, ['paid', 'refunded'], true),
            'resume' => false, 'choice' => $choice[0], 'channels' => implode(',', $choice[1]),
        ]);
    }

    private static function date(mixed $date): ?CarbonImmutable
    {
        return $date === null || $date === '' ? null
            : CarbonImmutable::parse($date, config('app.timezone', 'UTC'))->setTimezone('Asia/Jakarta');
    }

    private static function method(?string $name): ?string
    {
        return $name ? (self::METHODS[strtolower($name)] ?? Str::headline($name)) : null;
    }

    private static function paymentLabel(string $value): array
    {
        return match ($value) {
            'unpaid' => ['Belum dibayar', 'Unpaid'],
            'pending' => ['Menunggu', 'Pending'],
            'paid' => ['Lunas', 'Paid'],
            'refunded' => ['Dikembalikan', 'Refunded'],
            'failed' => ['Gagal', 'Failed'],
            'cancelled' => ['Dibatalkan', 'Cancelled'],
            'expired' => ['Kedaluwarsa', 'Expired'],
            default => ['Perlu diperiksa', 'Check payment'],
        };
    }

    // Keep precedence in sync with AccountOrderHistory. Roblox terminal details
    // describe the specific reason within the payment_failed group.
    private static function state(object $order, bool $held, ?CarbonImmutable $deadline, ?string $rbx = null): string
    {
        $status = $order->status;
        $payment = $order->payment_status;
        return match (true) {
            $held || $rbx === 'review' => 'on_review',
            $payment === 'refunded' => 'refunded',
            $status === 'cancelled' => 'cancelled',
            $status === 'failed' => 'failed',
            $payment === 'failed' => match ($rbx) {
                'expire' => 'expired', 'cancel' => 'payment_cancelled', 'deny' => 'payment_denied',
                default => 'payment_failed',
            },
            $status === 'completed' => 'completed',
            $status === 'processing' => 'processing',
            $payment === 'paid' => 'paid',
            $status !== 'pending' || $payment !== 'unpaid' => 'check',
            $deadline && !$deadline->isFuture() => 'expired',
            $rbx !== null && !in_array($rbx, ['new', 'snap', 'pending'], true) => 'check',
            default => 'awaiting_payment',
        };
    }

    private static function build(object $order, string $state, ?CarbonImmutable $deadline, array $data): stdClass
    {
        $sandbox = $data['sandbox'];
        [$tone, $title, $description] = match ($state) {
            'on_review' => ['wait',
                $data['roblox'] ? ['Perlu pemeriksaan', 'Review required'] : ['Pembayaran sedang ditinjau', 'Payment under review'],
                ['Jangan bayar ulang selama pemeriksaan berlangsung.', 'Do not pay again while the review is in progress.']],
            'refunded' => ['neutral', ['Dana dikembalikan', 'Payment refunded'],
                ['Pengembalian dana tercatat untuk pesanan ini.', 'A refund has been recorded for this order.']],
            'cancelled' => ['neutral', ['Pesanan dibatalkan', 'Order cancelled'],
                ['Pesanan ini sudah ditutup. Simpan kode pesanan jika kamu perlu bantuan.', 'This order is closed. Keep the order code for support.']],
            'failed' => ['error', ['Pesanan gagal', 'Order failed'],
                ['Hubungi tim HRZPLAY dengan kode pesanan ini untuk bantuan.', 'Contact HRZPLAY with this order code for help.']],
            'payment_failed' => ['error', ['Pembayaran gagal', 'Payment failed'],
                ['Jika saldo terpotong, hubungi tim HRZPLAY sebelum memesan lagi.', 'If you were charged, contact HRZPLAY before placing another order.']],
            'payment_denied' => ['error', ['Pembayaran ditolak', 'Payment declined'],
                ['Jika saldo terpotong, hubungi tim HRZPLAY untuk bantuan.', 'If you were charged, contact HRZPLAY for help.']],
            'payment_cancelled' => ['neutral', ['Pembayaran dibatalkan', 'Payment cancelled'],
                ['Pembayaran ini sudah ditutup.', 'This payment is closed.']],
            'expired' => ['neutral', ['Batas pembayaran telah berakhir', 'Payment window closed'],
                ['Pesanan kedaluwarsa. Jika sudah membayar, hubungi tim HRZPLAY.', 'This order has expired. Contact HRZPLAY if you already paid.']],
            'completed' => ['ok', ['Pesanan selesai', 'Order completed'],
                $sandbox ? ['Simulasi pesanan selesai.', 'The test order is complete.']
                    : ['Cek item di akun game tujuanmu.', 'Check the items in your game account.']],
            'processing' => ['active', ['Pesanan sedang diproses', 'Order in progress'],
                ['Tim HRZPLAY sedang memproses pesananmu.', 'HRZPLAY is processing your order.']],
            'paid' => ['ok', $sandbox ? ['Pembayaran uji berhasil', 'Test payment successful'] : ['Pembayaran diterima', 'Payment received'],
                ['Pembayaran terkonfirmasi. Pesanan menunggu proses top up.', 'Payment confirmed. The top up is queued.']],
            'awaiting_payment' => ['wait', ['Menunggu pembayaran', 'Awaiting payment'],
                $data['pay'] ? ['Selesaikan pembayaran untuk melanjutkan pesanan.', 'Complete payment to continue.']
                    : ($data['roblox'] || $data['email'] !== ''
                        ? ['Pembayaran belum tersedia. Cek status sebelum mencoba lagi.', 'Payment is unavailable. Check the status before retrying.']
                        : ['Email kontak belum tersedia. Hubungi tim HRZPLAY untuk bantuan.', 'The contact email is missing. Contact HRZPLAY for help.'])],
            default => ['neutral', ['Cek pembayaran', 'Check payment'],
                ['Periksa status pembayaran sebelum membuat pesanan baru.', 'Check your payment status before placing another order.']],
        };

        $steps = [];
        $completed = match ($state) {
            'awaiting_payment' => 1, 'paid', 'processing' => 2, 'completed' => 4, default => 0,
        };
        if ($completed && ($completed === 1 || $order->payment_status === 'paid')) {
            foreach ([['Dibuat','Created'], ['Pembayaran','Payment'], ['Diproses','Processing'], ['Selesai','Complete']] as $n => $label) {
                $steps[] = ['label' => $label, 'phase' => $n < $completed ? 'done'
                    : ($n === $completed && $state !== 'paid' ? 'current' : 'next')];
            }
        }

        $slug = (string) $data['slug'];
        $file = match ($slug) {
            'call-of-duty-mobile' => 'call-of-duty', 'roblox' => 'roblox-blue', default => $slug,
        };
        $icon = null;
        if (preg_match('/\A[a-z0-9-]+\z/', $slug)) {
            foreach (["assets/icon/$file.webp", "assets/icon/$slug.webp", "assets/images/games/$slug.webp"] as $asset) {
                if (is_file(public_path($asset))) {
                    $icon = asset($asset);
                    break;
                }
            }
        }
        $help = trim((string) config('hrzplay.social.whatsapp', ''));
        $whatsapp = filter_var($help, FILTER_VALIDATE_URL) && parse_url($help, PHP_URL_SCHEME) === 'https'
            && trim((string) parse_url($help, PHP_URL_PATH), '/') !== '';
        $repeat = in_array($state, ['completed', 'expired', 'cancelled', 'payment_cancelled', 'refunded'], true)
            && preg_match('/\A[a-z0-9-]+\z/', $slug)
            && config('games.availability.'.$slug) === true
            && ($data['roblox'] || ($order->game?->is_active && $order->game?->status === 'available'));

        return (object) ($data + [
            'state' => $state, 'tone' => $tone, 'title' => $title, 'description' => $description,
            'steps' => $steps, 'icon' => $icon, 'code' => $order->order_code,
            'quantity' => array_sum(array_column($data['items'], 'quantity')),
            'created' => self::date($order->created_at ?? null),
            'deadline' => in_array($state, ['awaiting_payment', 'expired'], true) ? $deadline : null,
            'payment' => self::paymentLabel((string) $order->payment_status),
            'confirmed' => in_array($order->payment_status, ['paid', 'refunded'], true),
            'repeat' => $repeat ? route('games.show', $slug) : null,
            'help' => $whatsapp ? $help : route('home').'#faq', 'whatsapp' => $whatsapp,
        ]);
    }
}
