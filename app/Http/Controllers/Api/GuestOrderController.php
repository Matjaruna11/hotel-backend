<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RoomQrCode;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GuestOrderController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'room_token' => ['required', 'string'],
            'locale' => ['nullable', 'in:ar,en,fr,id,tr,uz'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $qr = RoomQrCode::with('room')
            ->where('token_hash', hash('sha256', $data['room_token']))
            ->where('is_active', true)
            ->first();

        if (
            !$qr ||
            ($qr->expires_at && $qr->expires_at->isPast()) ||
            !$qr->room ||
            !$qr->room->is_active ||
            $qr->room->operational_status === 'maintenance'
        ) {
            return response()->json([
                'success' => false,
                'message' => 'رمز الغرفة غير صالح أو الغرفة غير متاحة حالياً.',
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($data, $qr) {
                $productIds = collect($data['items'])
                    ->pluck('product_id')
                    ->unique();

                $products = Product::with(['category.service', 'translations'])
                    ->whereIn('id', $productIds)
                    ->where('is_available', true)
                    ->whereHas('category', function ($q) {
                        $q->where('is_active', true)
                          ->whereHas('service', fn ($sq) => $sq->where('is_active', true));
                    })
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($products->count() !== $productIds->count()) {
                    throw new \Exception('عذراً، بعض الخدمات أو الأصناف المختارة غير متاحة حالياً.');
                }

                $orderToken = Str::random(64);

                $order = Order::create([
                    'order_number' => 'JB-' . strtoupper(Str::random(8)),
                    'room_id' => $qr->room_id,
                    'guest_token_hash' => hash('sha256', $orderToken),
                    'status' => 'new',
                    'total_amount' => 0,
                    'currency' => 'SAR',
                    'guest_locale' => $data['locale'] ?? 'ar',
                    'notes' => $data['notes'] ?? null,
                ]);

                $total = 0;

                foreach ($data['items'] as $item) {
                    $product = $products->get($item['product_id']);
                    $price = (float) $product->price;
                    $quantity = (int) $item['quantity'];
                    $lineTotal = $price * $quantity;

                    $translation = $product->translations
                        ->firstWhere('locale', $data['locale'] ?? 'ar')
                        ?? $product->translations->firstWhere('locale', 'ar');

                    $name = $translation?->name ?? 'Product #' . $product->id;

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_name' => $name,
                        'quantity' => $quantity,
                        'unit_price' => $price,
                        'line_total' => $lineTotal,
                    ]);

                    $total += $lineTotal;
                }

                $order->update([
                    'total_amount' => $total,
                ]);

                $qr->update([
                    'last_used_at' => now(),
                ]);

                return [
                    'order' => $order->load('items'),
                    'tracking_token' => $orderToken,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'تم إرسال طلبك بنجاح.',
                'order' => $result['order'],
                'tracking_token' => $result['tracking_token'],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function track(Request $request, $orderNumber)
    {
        $token = $request->header('X-Guest-Token');

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'رمز المتابعة مطلوب.',
            ], 401);
        }

        $order = Order::with('items')
            ->where('order_number', $orderNumber)
            ->where('guest_token_hash', hash('sha256', $token))
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'الطلب غير موجود.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'order' => $order,
        ]);
    }
}
