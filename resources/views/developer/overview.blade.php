@extends('layouts.developer')

@section('title', 'Overview · Developer Console')

@section('content')
@php
    $fmt = static fn ($n) => number_format((int) $n, 0, ',', '.');
    $rate = $stats['success_rate'];
    $rateText = $rate === null ? '—' : str_replace('.', ',', (string) $rate).'%';
    $latency = $stats['average_latency'];
    $snapshot = now('Asia/Jakarta')->locale('id');
    $lookupUrl = route('api.v1.roblox.lookup');
@endphp
<div class="title-row">
    <div>
        <h1>Overview</h1>
        <p>Seluruh riwayat · <span>{{ $fmt($stats['successful_requests']) }} berhasil</span> · <span>{{ $fmt($stats['failed_requests']) }} gagal</span></p>
    </div>
    <div class="snapshot">
        <time datetime="{{ $snapshot->toIso8601String() }}">{{ $snapshot->translatedFormat('d M Y') }} · {{ $snapshot->format('H.i') }} WIB</time>
        <a class="square bordered" href="{{ route('developer.overview') }}" title="Muat ulang data" aria-label="Muat ulang data">
            <svg><use href="#i-refresh"/></svg>
        </a>
    </div>
</div>

<dl class="metrics panel" aria-label="Statistik seluruh riwayat yang tercatat">
    <div>
        <dt><svg><use href="#i-pulse"/></svg>Total request</dt>
        <dd>{{ $fmt($stats['total_requests']) }}</dd>
    </div>
    <div>
        <dt><svg><use href="#i-check"/></svg>Tingkat sukses</dt>
        <dd>{{ $rateText }}</dd>
    </div>
    <div>
        <dt><svg><use href="#i-time"/></svg>Latensi rata-rata</dt>
        <dd>{{ $latency === null ? '—' : $fmt($latency) }}@if($latency !== null) <small>ms</small>@endif</dd>
    </div>
    <div>
        <dt><svg><use href="#i-key"/></svg>API key aktif</dt>
        <dd>{{ $fmt($stats['active_keys']) }}</dd>
    </div>
</dl>

<div class="middle">
    <section class="panel chart" id="activity" aria-labelledby="chart-title" tabindex="-1">
        <div class="section-head">
            <div>
                <h2 id="chart-title">Aktivitas API</h2>
                <p>7 hari terakhir · WIB</p>
            </div>
            <div class="switch" role="group" aria-label="Mode grafik" hidden>
                <button type="button" data-mode="daily" aria-pressed="true">Harian</button>
                <button type="button" data-mode="sum" aria-pressed="false">Kumulatif</button>
            </div>
        </div>
        <div class="chart-total">
            <strong>{{ $fmt(collect($activity)->sum('total')) }}</strong> request
        </div>
        <div class="plot">
            <div class="lines" aria-hidden="true"></div>
            <div class="columns">
                @foreach ($activity as $point)
                    <button type="button" class="day" data-value="{{ (int) $point['total'] }}">
                        <span class="day-value">{{ $fmt($point['total']) }}</span>
                        <span class="day-label">{{ $point['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
        <span id="chart-note" class="sr" aria-live="polite"></span>
    </section>

    <section class="panel endpoint" aria-labelledby="service-title">
        @include('developer.partials.blueprint')
        <div class="endpoint-body">
            <h2 id="service-title">Roblox Lookup <span>v1</span></h2>
            <p>Cari profil dan avatar dari username.</p>
            <div class="url-line">
                <code><b>POST</b> /api/v1/roblox/lookup</code>
                <button type="button" class="square" data-copy="endpoint-url" aria-label="Salin URL lengkap" title="Salin URL lengkap">
                    <svg><use href="#i-copy"/></svg>
                </button>
            </div>
            <button type="button" class="link" data-open="docs" aria-haspopup="dialog">
                <svg><use href="#i-book"/></svg> Lihat dokumentasi
            </button>
        </div>
    </section>
</div>

<section id="requests" class="panel recent" aria-labelledby="log-title" tabindex="-1">
    <div class="section-head">
        <div>
            <h2 id="log-title">Log request</h2>
            <p>Maksimal 10 request terbaru · WIB</p>
        </div>
        @if ($recentRequests->isNotEmpty())
            <div class="tools">
                <label class="search">
                    <svg><use href="#i-search"/></svg>
                    <input type="search" placeholder="Cari ID atau endpoint" aria-label="Cari ID atau endpoint" maxlength="255" autocomplete="off">
                </label>
                <label class="filter">
                    <svg><use href="#i-filter"/></svg>
                    <select aria-label="Filter status HTTP">
                        <option value="">Semua status</option>
                        <option value="2">2xx · Sukses</option>
                        <option value="3">3xx · Redirect</option>
                        <option value="4">4xx · Klien</option>
                        <option value="5">5xx · Server</option>
                    </select>
                </label>
            </div>
        @endif
    </div>
    @if ($recentRequests->isNotEmpty())
        <div class="table-shell">
            <table>
                <thead>
                    <tr><th>Waktu</th><th>Endpoint</th><th>Status</th><th>Latensi</th><th>Request ID</th></tr>
                </thead>
                <tbody>
                    @foreach ($recentRequests as $entry)
                        @php
                            $when = $entry->created_at->copy()->setTimezone('Asia/Jakarta')->locale('id');
                            $path = '/'.ltrim($entry->endpoint, '/');
                        @endphp
                        <tr data-log data-id="{{ $entry->request_id }}" data-status="{{ $entry->status_code }}"
                            data-error="{{ $entry->error_code }}" data-time="{{ $when->translatedFormat('d M Y, H:i:s') }} WIB">
                            <td><time datetime="{{ $when->toIso8601String() }}">{{ $when->translatedFormat('d M, H:i:s') }}</time></td>
                            <td class="resource"><code><b>{{ $entry->method }}</b> <span>{{ $path }}</span></code></td>
                            <td><span class="http">{{ $entry->status_code }}</span></td>
                            <td class="ms">{{ $fmt($entry->response_time_ms) }} ms</td>
                            <td class="request-id">
                                <button type="button" data-detail aria-haspopup="dialog" aria-label="Detail request {{ $entry->request_id }}">
                                    {{ substr($entry->request_id, 0, 8) }}…
                                </button>
                                <button type="button" class="square" data-copy-log aria-label="Salin request ID {{ $entry->request_id }}" title="Salin request ID">
                                    <svg><use href="#i-copy"/></svg>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="empty" id="no-matches" hidden>
            <p>Tidak ada request yang cocok.</p>
            <button type="button" class="link" data-reset>Hapus filter</button>
        </div>
        <div class="table-foot">
            <span role="status" id="result-count">{{ $recentRequests->count() }} request</span>
            <button type="button" class="link" data-export>Ekspor CSV</button>
        </div>
    @else
        <div class="empty">
            <svg><use href="#i-list"/></svg>
            <h3>Belum ada request</h3>
            <p>Log akan muncul setelah kamu memakai API key yang valid.</p>
            <button type="button" class="link" data-open="sample">Lihat contoh kode</button>
        </div>
    @endif
</section>
@endsection

@section('dialogs')
    @include('developer.partials.dialogs')
@endsection
