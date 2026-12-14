<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\TableSession;
use App\Models\WaiterCall;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $gunlukCiro = (int) Payment::query()
            ->where('status', 'paid')
            ->where('paid_at', '>=', now()->startOfDay())
            ->sum('amount');

        $haftalikCiro = (int) Payment::query()
            ->where('status', 'paid')
            ->where('paid_at', '>=', now()->startOfWeek())
            ->sum('amount');

        $aylikCiro = (int) Payment::query()
            ->where('status', 'paid')
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('amount');

        
        $openTablesCount = TableSession::open()->count();
        $activeOrdersCount = Order::whereIn('status', ['pending', 'preparing', 'ready'])->count();
        $pendingCallsCount = WaiterCall::pending()->count();

        $paymentMethods = Payment::query()
            ->select('method', DB::raw('COUNT(*) as payment_count'),
            DB::raw('SUM(amount) as total_amount'))
            ->where('status', 'paid')
            ->where('paid_at', '>=', now()->startOfMonth())
            ->groupBy('method')
            ->get()
            ->keyBy('method');

        $topProducts = OrderItem::query()
            ->select(
                'product_name',
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(unit_price * quantity) as total_revenue')
            )
            ->whereHas('order', function ($query) {
                $query->where('status', '!=', 'cancelled');
            })
            ->groupBy('product_name')
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();

        $startDate = now()->subDays(6)->startOfDay();

        $rawDaily = Payment::query()
            ->select(DB::raw('DATE(paid_at) as day'), DB::raw('SUM(amount) as total_amount'))
            ->where('status', 'paid')
            ->where('paid_at', '>=', $startDate)
            ->groupBy(DB::raw('DATE(paid_at)'))
            ->pluck('total_amount', 'day');

        $chartLabels = [];
        $chartValues = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dateKey = $date->format('Y-m-d');

            $chartLabels[] = $date->format('d.m');
            $chartValues[] = round(((int) ($rawDaily[$dateKey] ?? 0)) / 100 ,2);
        }

        return view('admin.dashboard', compact(
            'gunlukCiro',
            'haftalikCiro',
            'aylikCiro',
            'openTablesCount',
            'activeOrdersCount',
            'pendingCallsCount',
            'paymentMethods',
            'topProducts',
            'chartLabels',
            'chartValues',
        ));
    }
}
