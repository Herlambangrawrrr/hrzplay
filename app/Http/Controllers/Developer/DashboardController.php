<?php

namespace App\Http\Controllers\Developer;

use App\Http\Controllers\Controller;
use App\Models\ApiRequestLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $logs = ApiRequestLog::query()
            ->whereHas('apiKey', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            });

        $totalRequests = (clone $logs)->count();

        $successfulRequests = (clone $logs)
            ->whereBetween('status_code', [200, 299])
            ->count();

        $failedRequests = (clone $logs)
            ->where('status_code', '>=', 400)
            ->count();

        $activeKeys = $user->apiKeys()
            ->whereNull('revoked_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->count();

        $stats = [
            'total_requests' => $totalRequests,
            'successful_requests' => $successfulRequests,
            'failed_requests' => $failedRequests,
            'active_keys' => $activeKeys,

            'success_rate' => $totalRequests > 0
                ? round(
                    ($successfulRequests / $totalRequests) * 100,
                    2
                )
                : null,

            'average_latency' => $totalRequests > 0
                ? (int) round((clone $logs)->avg('response_time_ms'))
                : null,
        ];

        $recentRequests = (clone $logs)
            ->latest('id')
            ->limit(10)
            ->get();

        $activity = collect(range(6, 0))
            ->map(function ($offset) use ($logs) {
                $day = now('Asia/Jakarta')
                    ->subDays($offset)
                    ->startOfDay();

                $start = $day->copy()->utc();
                $end = $day->copy()->addDay()->utc();

                return [
                    'label' => $day->format('d M'),
                    'total' => (clone $logs)
                        ->where('created_at', '>=', $start)
                        ->where('created_at', '<', $end)
                        ->count(),
                ];
            });

        return view('developer.overview', compact(
            'stats',
            'recentRequests',
            'activity'
        ));
    }
}
