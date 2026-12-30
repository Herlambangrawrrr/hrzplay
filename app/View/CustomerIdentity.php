<?php

namespace App\View;

use App\Models\User;
use Illuminate\Support\Str;

final class CustomerIdentity
{
    public static function for(User $user): array
    {
        $name = trim((string) $user->name);
        $parts = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = Str::substr($parts[0] ?? 'H', 0, 1);
        if (count($parts) > 1) {
            $initials .= Str::substr($parts[array_key_last($parts)], 0, 1);
        }

        $email = (string) $user->email;
        $at = strrpos($email, '@');

        return [
            'name' => $name ?: 'Pelanggan HRZPLAY',
            'initials' => Str::upper($initials),
            'email' => $email,
            'masked_email' => $at === false ? '••••' : Str::substr($email, 0, 1).'•••'.substr($email, $at),
            'email_verified' => $user->email_verified_at !== null,
            'joined' => $user->created_at?->copy()->setTimezone('Asia/Jakarta'),
        ];
    }
}
