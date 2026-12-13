<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminOrderController extends Controller
{
        // عرض جميع الطلبات
    public function index(Request $request)
    {
        $orders = Order::with(['room', 'items.product.category.service', 'statusHistory.user'])
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }


    // عرض تفاصيل طلب
    public function show($id)
    {
        $order = Order::with([
            'room',
            'items',
            'statusHistory.user'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    // تحديث حالة الطلب
    public function updateStatus(Request $request, $id)
    {
        $data = $request->validate([
            'status' => [
                'required',
                'in:new,processing,completed,cancelled'
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        return DB::transaction(function () use ($request, $data, $id) {

            $order = Order::lockForUpdate()->findOrFail($id);

            $oldStatus = $order->status;

            if ($oldStatus === $data['status']) {
                return response()->json([
                    'success' => true,
                    'message' => 'حالة الطلب لم تتغير.',
                    'data' => $order,
                ]);
            }

            $order->update([
                'status' => $data['status'],
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'changed_by' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => $data['status'],
                'notes' => $data['notes'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث حالة الطلب.',
                'data' => $order->fresh(),
            ]);
        });
    }
}
