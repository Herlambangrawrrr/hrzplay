<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SavedGameAccount;
use App\Models\User;
use App\Services\AccountOrderHistory;
use App\View\CustomerIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class OverviewController extends Controller
{
    public function __construct(private AccountOrderHistory $history) {}

    private const RECENT_LIMIT = 5;
    private const ACCOUNT_LIMIT = 3;

    public function __invoke(Request $request): View
    {
        $user = $request->user('web');
        abort_unless($user instanceof User && $user->role === 'customer', 403);

        $orders = $this->history->ordersFor($user);
        $summary = $this->summaryByMode($orders);
        [$focus, $recent] = $this->overviewOrders($orders, $summary);

        return view('account.index', [
            'customer' => CustomerIdentity::for($user),
            'summaryByMode' => $summary,
            'priorityOrder' => $focus,
            'recentOrders' => $recent,
            'savedAccounts' => $this->savedAccounts($user),
        ]);
    }

    private function summaryByMode(Builder $orders): array
    {
        $empty = [
            'total' => 0, 'awaiting_payment' => 0, 'processing' => 0,
            'completed' => 0, 'on_review' => 0, 'paid' => 0,
        ];
        $summary = ['production' => $empty, 'unclassified' => $empty];
        if (app()->environment('local', 'testing')) {
            $summary['sandbox'] = $empty;
        }

        $groups = (clone $orders)->toBase()
            ->select(['payment_mode', 'overview_state'])
            ->selectRaw('COUNT(*) AS quantity')
            ->groupBy('payment_mode', 'overview_state')
            ->get();

        foreach ($groups as $group) {
            $mode = $group->payment_mode ?? 'unclassified';
            if (! isset($summary[$mode])) {
                continue;
            }
            $count = (int) $group->quantity;
            $summary[$mode]['total'] += $count;
            if (isset($empty[$group->overview_state])) {
                $summary[$mode][$group->overview_state] += $count;
            }
        }

        return $summary;
    }

    /**
     * Tonjolkan satu tagihan aktif meskipun lebih lama dari lima pesanan terbaru.
     * Dahulukan transaksi non-sandbox, tenggat terdekat, kemudian pesanan terbaru.
     */
    private function overviewOrders(Builder $orders, array $summary): array
    {
        $recent = (clone $orders)->orderByDesc('created_at')->orderByDesc('id')
            ->limit(self::RECENT_LIMIT)->get();

        $priority = null;
        if (array_sum(array_column($summary, 'awaiting_payment')) > 0) {
            $priority = (clone $orders)->where('overview_state', 'awaiting_payment')
                ->orderByRaw("CASE WHEN payment_mode = 'sandbox' THEN 1 ELSE 0 END")
                ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('expires_at')
                ->orderByDesc('created_at')->orderByDesc('id')->first();
        }

        if ($priority) {
            $recent = $recent->reject(static fn (Order $order) => $order->is($priority));
            $recent->prepend($priority);
        }

        $recent->load([
            'game:id,name,slug',
            'items' => fn ($items) => $items->select(['id', 'order_id', 'product_name', 'quantity'])
                ->orderBy('id'),
        ]);

        $focus = $priority ? $this->history->orderData($recent->shift()) : null;

        return [$focus, $recent->map(fn (Order $order) => $this->history->orderData($order))->values()->all()];
    }

    private function savedAccounts(User $user): array
    {
        return $user->savedGameAccounts()
            ->select(['id', 'game_id', 'game_user_id', 'username', 'display_name', 'label', 'is_favorite'])
            ->with('game:id,name,slug')
            ->orderByDesc('is_favorite')->orderByDesc('updated_at')->orderByDesc('id')
            ->limit(self::ACCOUNT_LIMIT)->get()
            ->map(static fn (SavedGameAccount $account) => [
                'id' => $account->getKey(),
                'game' => $account->game?->name,
                'game_slug' => $account->game?->slug,
                'username' => $account->username,
                'display_name' => $account->display_name,
                'label' => $account->label,
                'masked_id' => '•••'.Str::substr((string) $account->game_user_id, -3),
                'is_favorite' => (bool) $account->is_favorite,
            ])->all();
    }
}
