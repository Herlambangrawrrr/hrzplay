<?php

namespace App\View\Components\Developer;

use App\Models\ApiKey;
use Illuminate\View\Component;
use Illuminate\View\View;

final class KeyList extends Component
{
    public function render(): View
    {
        $keys = ApiKey::query()
            ->where('user_id', request()->user()->getAuthIdentifier())
            ->select(['name', 'key_prefix', 'rate_limit', 'expires_at', 'revoked_at'])
            ->latest('id')
            ->limit(20)
            ->get();

        return view('components.developer.key-list', compact('keys'));
    }
}
