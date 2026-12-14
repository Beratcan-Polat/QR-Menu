<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionArchiveController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $tableId = $request->query('table_id');

        $query = TableSession::query()
            ->with(['table', 'orders', 'payments'])
            ->where('status', 'closed');

        if (is_string($from) && $from !== '') {
            $query->whereDate('closed_at', '>=', $from);
        }

        if (is_string($to) && $to !== '') {
            $query->whereDate('closed_at', '<=', $to);
        }

        if (is_numeric($tableId)) {
            $query->where('table_id', (int) $tableId);
        }

        $sessions = $query
            ->latest('closed_at')
            ->paginate(15)
            ->withQueryString();

        $tables = RestaurantTable::orderBy('id')->get();

        return view('admin.sessions.index', compact('sessions', 'tables', 'from', 'to', 'tableId'));
    }

    public function show(TableSession $session): View
    {
        $session->load([
            'table',
            'guests',
            'orders.items',
            'payments.orderItems',
        ]);

        $ordersTotal = (int) $session->orders
            ->where('status', '!=', 'cancelled')
            ->sum('total_amount');

        $paidTotal = (int) $session->payments
            ->where('status', 'paid')
            ->sum('amount');

        return view('admin.sessions.show', compact('session', 'ordersTotal', 'paidTotal'));
    }
}
