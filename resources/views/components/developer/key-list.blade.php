<ul class="key-list">
    @forelse ($keys as $key)
        <li>
            <div>
                <strong>{{ $key->name }}</strong>
                <span>{{ $key->isRevoked() ? 'Dicabut' : ($key->isExpired() ? 'Kedaluwarsa' : 'Aktif') }}</span>
            </div>
            <code>{{ $key->key_prefix }}…</code>
            <p>{{ $key->rate_limit }} request/menit
                @if ($key->expires_at && !$key->isRevoked())
                    · Kedaluwarsa {{ $key->expires_at->copy()->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                @endif
            </p>
        </li>
    @empty
        <li>Belum ada API key di akun ini.</li>
    @endforelse
</ul>
