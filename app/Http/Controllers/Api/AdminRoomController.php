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
    public function generateQr($id)
    {
        $room = Room::findOrFail($id);

                if (!$room->is_active || in_array($room->operational_status, ['maintenance', 'needs_cleaning'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تسجيل دخول أو توليد QR الغرفة تحت الصيانة أو تحتاج تنظيف.',
            ], 422);
        }


        $token = Str::random(64);

        RoomQrCode::where('room_id', $room->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        RoomQrCode::create([
            'room_id' => $room->id,
            'token_hash' => hash('sha256', $token),
            'is_active' => true,
        ]);

        // تحديث حالة الغرفة إلى مشغولة عند إصدار QR للنزيل
        $room->update(['operational_status' => 'occupied']);

        $frontendUrl = rtrim(config('app.guest_frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/');

        return response()->json([
            'success' => true,
            'room_number' => $room->room_number,
            'qr_url' => $frontendUrl . '/guest/' . $token,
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
