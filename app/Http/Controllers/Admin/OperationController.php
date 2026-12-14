<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\WaiterCall;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class OperationController extends Controller
{
    public function index(): View
    {
        return view('admin.operations.index');
    }

    public function state(): JsonResponse
    {
        $tables = RestaurantTable::query()
            ->with(['activeSession.orders', 'activeSession.payments'])
            ->orderBy('id')
            ->get()
            ->map(function (RestaurantTable $table): array {
                $session = $table->activeSession;
                $remainingAmount = 0;

                if ($session) {
                    $ordersTotal = (int) $session->orders
                        ->where('status', '!=', 'cancelled')
                        ->sum('total_amount');
                    $paidTotal = (int) $session->payments
                        ->where('status', 'paid')
                        ->sum('amount');
                    $remainingAmount = max(0, $ordersTotal - $paidTotal);
                }

                return [
                    'id' => $table->id,
                    'table_number' => $table->table_number,
                    'table_uuid' => $table->table_uuid,
                    'is_active' => $table->is_active,
                    'menu_url' => route('table.access.show', ['table_uuid' => $table->table_uuid]),
                    'qr_url' => route('admin.tables.qr', ['table' => $table->id]),
                    'qr_download_url' => route('admin.tables.qr', ['table' => $table->id, 'download' => 1]),
                    'active_session' => $session ? [
                        'id' => $session->id,
                        'status' => $session->status,
                        'pin_code' => $session->pin_code,
                        'opened_at' => $session->opened_at?->format('H:i'),
                        'remaining_amount' => $remainingAmount,
                    ] : null,
                ];
            });

        $orders = Order::query()
            ->with(['items', 'tableSession.table'])
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(function (Order $order): array {
                return [
                    'id' => $order->id,
                    'table_number' => $order->tableSession?->table?->table_number ?? '-',
                    'status' => $order->status,
                    'total_amount' => $order->total_amount,
                    'created_at' => $order->created_at?->format('H:i'),
                    'items' => $order->items->map(fn ($item): array => [
                        'product_name' => $item->product_name,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                        'selected_options' => $item->selected_options ?? [],
                    ])->values(),
                ];
            });

        $waiterCalls = WaiterCall::query()
            ->with('table')
            ->whereIn('status', ['pending', 'acknowledged'])
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(function (WaiterCall $call): array {
                return [
                    'id' => $call->id,
                    'table_number' => $call->table?->table_number ?? '-',
                    'type' => $call->type,
                    'note' => $call->note,
                    'status' => $call->status,
                    'created_at' => $call->created_at?->format('H:i'),
                ];
            });

        $pendingPayments = Payment::query()
            ->with('tableSession.table')
            ->where('status', 'pending')
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(function (Payment $payment): array {
                return [
                    'id' => $payment->id,
                    'table_number' => $payment->tableSession?->table?->table_number ?? '-',
                    'split_type' => $payment->split_type,
                    'method' => $payment->method,
                    'amount' => $payment->amount,
                    'created_at' => $payment->created_at?->format('H:i'),
                ];
            });

        $pendingSessions = TableSession::query()
            ->with(['table', 'guests', 'orders.items'])
            ->where('status', 'awaiting_approval')
            ->latest('opened_at')
            ->get()
            ->map(function (TableSession $session): array {
                $awaitingOrders = $session->orders->where('status', 'awaiting_approval');

                return [
                    'id' => $session->id,
                    'table_number' => $session->table?->table_number ?? '-',
                    'opened_at' => $session->opened_at?->format('H:i'),
                    'guests_count' => $session->guests->count(),
                    'orders_count' => $awaitingOrders->count(),
                    'total_amount' => (int) $awaitingOrders->sum('total_amount'),
                    'items' => $awaitingOrders->flatMap(fn ($order) => $order->items)->map(fn ($item): array => [
                        'product_name' => $item->product_name,
                        'quantity' => $item->quantity,
                        'selected_options' => $item->selected_options ?? [],
                    ])->values(),
                ];
            });

        return response()->json([
            'pending_sessions' => $pendingSessions,
            'tables' => $tables,
            'orders' => $orders,
            'waiter_calls' => $waiterCalls,
            'pending_payments' => $pendingPayments,
        ]);
    }

    public function tableQr(Request $request, RestaurantTable $table): Response
    {
        $url = route('table.access.show', ['table_uuid' => $table->table_uuid]);

        $qrCode = new QrCode(
            data: $url,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 500,
            margin: 20,
        );

        $writer = new PngWriter();
        $result = $writer->write($qrCode);

        $headers = [
            'Content-Type' => $result->getMimeType(),
        ];

        if ($request->boolean('download')) {
            $slug = str_replace(' ', '-', strtolower($table->table_number));
            $headers['Content-Disposition'] = 'attachment; filename="qr-' . $slug . '.png"';
        }

        return response($result->getString(), 200, $headers);
    }
}
