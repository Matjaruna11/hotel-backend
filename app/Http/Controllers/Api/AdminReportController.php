<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class AdminReportController extends Controller
{
    public function summary(Request $request)
    {
        $orders = Order::query()
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->get();

        $completed = $orders->where('status', 'completed');
        $revenue = $orders->where('status', '!=', 'cancelled')->sum('total_amount');

        return response()->json([
            'success' => true,
            'data' => [
                'total_orders' => $orders->count(),
                'new_orders' => $orders->where('status', 'new')->count(),
                'processing_orders' => $orders->where('status', 'processing')->count(),
                'completed_orders' => $completed->count(),
                'cancelled_orders' => $orders->where('status', 'cancelled')->count(),
                'total_revenue' => round((float) $revenue, 2),
            ],
        ]);
    }

    public function exportCsv(Request $request)
    {
        $orders = Order::with(['room', 'items'])
            ->when($request->date, fn ($q, $d) => $q->whereDate('created_at', $d))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()
            ->get();

        $statusMap = [
            'new' => 'جديد',
            'processing' => 'قيد التنفيذ',
            'completed' => 'مكتمل',
            'cancelled' => 'ملغي',
        ];

        $filename = 'aljabri-financial-report-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($orders, $statusMap, $request) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM لدعم اللغة العربية في Excel بدون رموز غريبة
            fwrite($handle, "\xEF\xBB\xBF");

                        // 1. ترويسة التقرير الرسمية
            fputcsv($handle, ['تقرير التشغيل والمبيعات — فندق الجابري (Al-Jabri Hotel)'], ';');
            fputcsv($handle, [
                'نطاق التقرير:',
                ($request->from ?: 'البداية') . ' إلى ' . ($request->to ?: now()->format('Y-m-d')),
                'تاريخ التصدير:',
                now()->format('Y-m-d H:i'),
            ], ';');
            fputcsv($handle, [], ';');

            // 2. عناوين الأعمدة التفصيلية
            fputcsv($handle, [
                'رقم الطلب',
                'رقم الغرفة',
                'الطابق',
                'حالة الطلب',
                'الأصناف المطلوبة والأسعار الإفرادية',
                'إجمالي القطع',
                'الملاحظات',
                'إجمالي الفاتورة (ر.س)',
                'تاريخ ووقت الطلب',
            ], ';');

            $totalRevenue = 0;
            $totalItemsCount = 0;

            foreach ($orders as $order) {
                $itemsDetails = $order->items->map(function ($item) {
                    $priceLabel = (float) $item->unit_price === 0.0
                        ? 'مجاناً'
                        : number_format((float) $item->unit_price, 2, '.', '') . ' ر.س';
                    return "{$item->product_name} (×{$item->quantity} @ {$priceLabel})";
                })->implode(' | ');

                $itemsQty = $order->items->sum('quantity');
                $totalItemsCount += $itemsQty;

                if ($order->status !== 'cancelled') {
                    $totalRevenue += (float) $order->total_amount;
                }

                fputcsv($handle, [
                    $order->order_number,
                    $order->room?->room_number ?? '—',
                    $order->room?->floor ?? '—',
                    $statusMap[$order->status] ?? $order->status,
                    $itemsDetails,
                    $itemsQty,
                    $order->notes ?: 'لا يوجد',
                    number_format((float) $order->total_amount, 2, '.', ''),
                    $order->created_at?->format('Y-m-d H:i') ?? '—',
                ], ';');
            }

            // 3. قسم الملخص المالي والإحصائي
            fputcsv($handle, [], ';');
            fputcsv($handle, ['ملخص التقرير المالي والتشغيلي'], ';');
            fputcsv($handle, ['إجمالي عدد الطلبات', $orders->count()], ';');
            fputcsv($handle, ['الطلبات المكتملة', $orders->where('status', 'completed')->count()], ';');
            fputcsv($handle, ['الطلبات الملغية', $orders->where('status', 'cancelled')->count()], ';');
            fputcsv($handle, ['إجمالي عدد الأصناف المطلوبة', $totalItemsCount], ';');
            fputcsv($handle, ['صافي الإيرادات المعتمدة (ر.س)', number_format($totalRevenue, 2, '.', '') . ' ر.س'], ';');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
