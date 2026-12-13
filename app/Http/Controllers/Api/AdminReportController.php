<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Room;

class AdminReportController extends Controller
{
    public function summary()
    {
        $orders = Order::all();
        $completed = $orders->where('status', 'completed');

        $avgMinutes = $completed->count() > 0
            ? round($completed->avg(fn ($o) => max(1, $o->created_at->diffInMinutes($o->updated_at))))
            : 0;

        $revenue = $orders->where('status', '!=', 'cancelled')->sum('total_amount');

        return response()->json([
            'success' => true,
            'data' => [
                'total_orders' => $orders->count(),
                'new_orders' => $orders->where('status', 'new')->count(),
                'processing_orders' => $orders->where('status', 'processing')->count(),
                'completed_orders' => $completed->count(),
                'cancelled_orders' => $orders->where('status', 'cancelled')->count(),
                'avg_processing_minutes' => $avgMinutes,
                'total_revenue' => round((float) $revenue, 2),
                'rooms_summary' => [
                    'available' => Room::where('operational_status', 'available')->count(),
                    'occupied' => Room::where('operational_status', 'occupied')->count(),
                    'needs_cleaning' => Room::where('operational_status', 'needs_cleaning')->count(),
                    'maintenance' => Room::where('operational_status', 'maintenance')->count(),
                ],
            ],
        ]);
    }

    public function exportCsv(\Illuminate\Http\Request $request)
    {
        $orders = Order::with(['room', 'items'])
        ->when($request->date, fn ($q, $d) => $q->whereDate('created_at', $d))
        ->latest()
        ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="aljabri-orders-' . now()->format('Y-m-d') . '.csv"',
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['رقم الطلب', 'الغرفة', 'الأصناف', 'الملاحظات', 'الإجمالي', 'الحالة', 'التاريخ'], ';');

            foreach ($orders as $order) {
                $itemsText = $order->items->map(fn ($i) => "{$i->product_name} ({$i->quantity})")->implode(' | ');
                fputcsv($file, [
                    $order->order_number,
                    $order->room?->room_number ?? '-',
                    $itemsText,
                    $order->notes ?? '-',
                    $order->total_amount,
                    $order->status,
                    $order->created_at?->format('Y-m-d H:i'),
                ], ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
