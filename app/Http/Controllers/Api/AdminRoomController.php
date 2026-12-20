<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomQrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminRoomController extends Controller
{
    //عرض الغرف
        public function index()
    {
        // إبطال الإقامات المنتهية تلقائياً وتحويل غرفها إلى (تحتاج تنظيف)
        $expiredQrs = \App\Models\RoomQrCode::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($expiredQrs as $qr) {
            $qr->update(['is_active' => false]);
            \App\Models\Room::where('id', $qr->room_id)
                ->where('operational_status', 'occupied')
                ->update(['operational_status' => 'needs_cleaning']);
        }

        return response()->json([
            'success' => true,
            'data' => Room::orderBy('room_number')->get(),
        ]);
    }

     //إضافة غرف
    public function store(Request $request)
    {
        $data = $request->validate([
            'room_number' => ['required', 'string', 'max:20', 'unique:rooms,room_number'],
            'floor' => ['nullable', 'string', 'max:20'],
            'room_type' => ['nullable', 'string', 'max:50'],
        ]);

        $room = Room::create([
            ...$data,
            'operational_status' => 'available',
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'data' => $room,
        ], 201);
    }

    //لحذف غرفة بعد اضافتها (خاصة للمدير مدير النظام)
    public function destroy($id)
    {
      $room = Room::findOrFail($id);
      $room->qrCodes()->delete();
      $room->delete();

    return response()->json([
        'success' => true,
        'message' => 'تم حذف الغرفة بنجاح.',
       ]);
    }

    //تعديل الغرف
    public function update(Request $request, $id)
    {

       $room = Room::findOrFail($id);
            $user = $request->user();
        if ($user->role === 'housekeeping' && $room->operational_status !== 'needs_cleaning') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن اعتماد التنظيف إلا للغرف التي حالتها (تحتاج تنظيف).',
            ], 422);
        }

        $data = $request->validate([
            'room_number' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('rooms', 'room_number')->ignore($room->id),
            ],
            'floor' => ['nullable', 'string', 'max:20'],
            'room_type' => ['nullable', 'string', 'max:50'],
            'operational_status' => ['sometimes', 'in:available,occupied,needs_cleaning,maintenance'],
            'maintenance_notes' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        // إذا أصبحت الغرفة تحت الصيانة تُعطّل تلقائياً وتُبطل رموزها
        if (isset($data['operational_status']) && $data['operational_status'] === 'maintenance') {
            $data['is_active'] = false;
            RoomQrCode::where('room_id', $room->id)->update(['is_active' => false]);
        }

        // إذا تم تسجيل خروج النزيل (تحتاج تنظيف) تُبطل رموز QR القديمة لحماية الخصوصية
        if (isset($data['operational_status']) && $data['operational_status'] === 'needs_cleaning') {
            RoomQrCode::where('room_id', $room->id)->update(['is_active' => false]);
        }

        // إذا أصبحت الغرفة جاهزة بعد التنظيف أو الصيانة تُفعّل تلقائياً
        if (isset($data['operational_status']) && $data['operational_status'] === 'available') {
            $data['is_active'] = true;
            $data['maintenance_notes'] = null;
        }

        $room->update($data);

        return response()->json([
            'success' => true,
            'data' => $room,
        ]);
    }
    //إنشاء QR للغرف
 
        public function generateQr(Request $request, $id)
    {
        $room = Room::findOrFail($id);

        if (!$room->is_active || in_array($room->operational_status, ['maintenance', 'needs_cleaning'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تسجيل دخول أو توليد QR لغرفة تحت الصيانة أو تحتاج تنظيف.',
            ], 422);
        }

        $nights = max(1, (int) $request->input('nights', 1));
        // موعد المغادرة المعتمد: الساعة 12:00 ظهراً بعد عدد الليالي المحدد
        $checkoutAt = now()->addDays($nights)->setTime(12, 0, 0);

        $room->qrCodes()->update(['is_active' => false]);

        $rawToken = Str::random(64);
        $room->qrCodes()->create([
            'token_hash' => hash('sha256', $rawToken),
            'is_active'  => true,
            'expires_at' => $checkoutAt,
        ]);

        $room->update(['operational_status' => 'occupied']);

        $frontendUrl = rtrim(config('app.frontend_url', 'http://localhost:3000'), '/');

        return response()->json([
            'success'     => true,
            'qr_url'      => "{$frontendUrl}/guest/{$rawToken}",
            'expires_at'  => $checkoutAt->toIso8601String(),
        ]);
    }


     //تعطيل الغرف
    public function deactivate($id)
    {
        $room = Room::findOrFail($id);

        $room->update([
            'is_active' => false,
            'operational_status' => 'maintenance',
        ]);

        RoomQrCode::where('room_id', $room->id)
            ->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'تم وضع الغرفة تحت الصيانة وتعطيل رموزها.',
        ]);
    }
}
