<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\SavedGameAccountService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\View;

final class SavedGameAccountController extends Controller
{
    public function __construct(private SavedGameAccountService $service) {}

    public function index(Request $request): View
    {
        $data = $request->validate(['q'=>'nullable|string|max:100', 'filter'=>'nullable|in:all,favorite']);
        $q = trim($data['q'] ?? '');
        $filter = $data['filter'] ?? 'all';
        $all = $request->user('web')->savedGameAccounts()->with('game')->orderByDesc('is_favorite')->orderByDesc('id')->get();
        $accounts = $all->filter(function ($account) use ($q, $filter) {
            if ($filter === 'favorite' && !$account->is_favorite) return false;
            $fields = [$account->game?->name, $account->label, $account->username, $account->display_name, $account->game_user_id, $account->game_zone_id];
            return $q === '' || collect($fields)->contains(fn ($value) => mb_stripos((string) $value, $q) !== false);
        });
        $availableGames = \App\Models\Game::query()->where('is_active', true)->where('status', 'available')
            ->whereIn('slug', ['roblox', 'mobile-legends'])->orderBy('name')->get()
            ->filter(fn ($game) => config('games.availability.'.$game->slug, false));
        return view('account.game-accounts', ['availableGames'=>$availableGames, 'accounts'=>$accounts, 'total'=>$all->count(), 'q'=>$q, 'filter'=>$filter,
            'limit'=>max(1, (int) config('hrz_saved_accounts.max_per_customer', 30))]);
    }

    public function store(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate(['game'=>'required|in:roblox,mobile-legends', 'proof'=>'required|string|regex:/^[A-Za-z0-9]{48}$/D',
            'label'=>'nullable|string|max:60', 'is_favorite'=>'sometimes|boolean']);
        $account = $this->service->save($request, $data['game'], $data['proof'], $data['label'] ?? null, (bool) ($data['is_favorite'] ?? false));
        if ($request->expectsJson()) return response()->json(['id'=>$account->id, 'message'=>'Akun game berhasil disimpan.'], 201);
        return redirect()->route('account.game-accounts')->with('saved_account_notice', 'Akun game berhasil disimpan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['label'=>'present|nullable|string|max:60', 'is_favorite'=>'required|boolean']);
        $this->service->update($request, $id, $data['label'], (bool) $data['is_favorite']);
        return redirect()->route('account.game-accounts')->with('saved_account_notice', 'Akun game berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $this->service->delete($request, $id);
        return redirect()->route('account.game-accounts')->with('saved_account_notice', 'Akun game berhasil dihapus.');
    }
}
