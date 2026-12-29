<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        // Ringkasan transaksi.
        $totalOrders = Order::count();

        $pendingOrders = Order::where('status', 'pending')->count();

        $processingOrders = Order::where('status', 'processing')->count();

        $completedOrders = Order::where('status', 'completed')->count();

        $otherOrders = Order::whereIn('status', [
            'cancelled',
            'failed',
        ])->count();

        // Pendapatan hanya berasal dari pembayaran yang sudah dikonfirmasi.
        $paidRevenue = Order::where('payment_status', 'paid')
            ->sum('total_amount');

        // Jumlah akun pelanggan, tidak termasuk administrator.
        $totalCustomers = User::where('role', 'customer')->count();

        // Pesanan terbaru.
        $recentOrders = Order::with(['game', 'items'])
            ->latest()
            ->take(8)
            ->get();

        // Data pesanan enam bulan terakhir.
        $currentMonth = now()->startOfMonth();

        $startDate = $currentMonth->copy()->subMonths(5);

        $monthlyRows = Order::query()
            ->where('created_at', '>=', $startDate)
            ->selectRaw('
                YEAR(created_at) as year,
                MONTH(created_at) as month,
                COUNT(*) as total_orders
            ')
            ->groupByRaw('YEAR(created_at), MONTH(created_at)')
            ->get()
            ->keyBy(function ($row) {
                return sprintf('%04d-%02d', $row->year, $row->month);
            });

        $monthNames = [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
        ];

        $monthlyOrders = collect();

        for ($offset = 5; $offset >= 0; $offset--) {
            $date = $currentMonth->copy()->subMonths($offset);

            $key = $date->format('Y-m');

            $monthlyOrders->push([
                'label' => $monthNames[$date->month],
                'total' => (int) ($monthlyRows->get($key)?->total_orders ?? 0),
            ]);
        }

        $maxMonthlyOrders = max(
            1,
            (int) $monthlyOrders->max('total')
        );

        $monthlyOrders = $monthlyOrders->map(function ($month) use ($maxMonthlyOrders) {
            $month['height'] = $month['total'] > 0
                ? max(8, (int) round(($month['total'] / $maxMonthlyOrders) * 100))
                : 3;

            return $month;
        });

        // Distribusi status pesanan.
        $statusBreakdown = collect([
            [
                'label' => 'Menunggu',
                'count' => $pendingOrders,
                'key' => 'pending',
            ],
            [
                'label' => 'Diproses',
                'count' => $processingOrders,
                'key' => 'processing',
            ],
            [
                'label' => 'Selesai',
                'count' => $completedOrders,
                'key' => 'completed',
            ],
            [
                'label' => 'Dibatalkan / Gagal',
                'count' => $otherOrders,
                'key' => 'other',
            ],
        ])->map(function ($status) use ($totalOrders) {
            $status['percentage'] = $totalOrders > 0
                ? (int) round(($status['count'] / $totalOrders) * 100)
                : 0;

            return $status;
        });

        return view('admin.dashboard', compact(
            'totalOrders',
            'pendingOrders',
            'processingOrders',
            'completedOrders',
            'otherOrders',
            'paidRevenue',
            'totalCustomers',
            'recentOrders',
            'monthlyOrders',
            'statusBreakdown'
        ));
    }
}
