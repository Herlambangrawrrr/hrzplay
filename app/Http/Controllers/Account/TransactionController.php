<?php
namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountOrderHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

final class TransactionController extends Controller
{
    public function __invoke(Request $request, AccountOrderHistory $history): View|RedirectResponse
    {
        $user = $request->user('web');
        abort_unless($user instanceof User && $user->role === 'customer', 403);
        $states = [
            'all'=>'Semua status', 'awaiting_payment'=>'Menunggu pembayaran',
            'paid'=>'Lunas, menunggu proses', 'processing'=>'Diproses', 'completed'=>'Selesai',
            'on_review'=>'Sedang ditinjau', 'refunded'=>'Dana dikembalikan', 'cancelled'=>'Dibatalkan',
            'failed'=>'Pesanan gagal', 'payment_failed'=>'Pembayaran gagal', 'expired'=>'Kedaluwarsa', 'check'=>'Cek pembayaran',
        ];
        $filters = $request->validate([
            'q'=>'nullable|string|max:100', 'status'=>'nullable|in:'.implode(',', array_keys($states)),
            'period'=>'nullable|in:all,7,30,90', 'page'=>'nullable|integer|min:1|max:1000000',
        ]);
        $q = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? 'all';
        $period = $filters['period'] ?? 'all';
        $orders = $history->ordersFor($user);
        if ($q !== '') {
            // Escape SQL LIKE metacharacters using an explicit escape character.
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $orders->where(function (Builder $query) use ($pattern) {
                $query->whereRaw("orders.order_code LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('game', fn (Builder $game) => $game->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('items', fn (Builder $items) => $items->whereRaw("product_name LIKE ? ESCAPE '!'", [$pattern]));
            });
        }
        if ($status !== 'all') $orders->where('overview_state', $status);
        if ($period !== 'all') {
            $start = now('Asia/Jakarta')->startOfDay()->subDays((int) $period - 1);
            $orders->where('orders.created_at', '>=', $start->setTimezone(config('app.timezone', 'UTC')));
        }
        $transactions = $orders->with(['game:id,name,slug', 'items'=>fn ($items)=>$items->select(['id','order_id','product_name','quantity'])->orderBy('id')])
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(10)->appends(compact('q','status','period'));
        // A stale bookmark can point past the last page after the result set shrinks.
        if ($transactions->currentPage() > $transactions->lastPage()) {
            return redirect()->route('account.transactions', compact('q', 'status', 'period'));
        }
        $transactions->through(fn ($order) => $history->orderData($order));
        return view('account.transactions', compact('transactions','states','q','status','period'));
    }
}
