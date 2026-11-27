<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomQrCode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminRoomController extends Controller
{
    // عرض الغرف
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => Room::with('qrCodes')->orderBy('room_number')->get(),
        ]);
    }

    // إضافة غرفة
    public function store(Request $request)
    {
        $data = $request->validate([
            'room_number' => ['required', 'string', 'max:20', 'unique:rooms,room_number'],
            'floor' => ['nullable', 'string', 'max:20'],
            'room_type' => ['nullable', 'string', 'max:50'],
        ]);

        $room = Room::create($data);

        return response()->json([
            'success' => true,
            'data' => $room,
        ], 201);
    }

    // تعديل غرفة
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
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $room->update($data);

        return response()->json([
            'success' => true,
            'data' => $room,
        ]);
    }

    // إنشاء QR للغرفة
    public function generateQr($id)
    {
        $room = Room::findOrFail($id);

        $token = \Illuminate\Support\Str::random(64);

        RoomQrCode::where('room_id', $room->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        RoomQrCode::create([
            'room_id' => $room->id,
            'token_hash' => hash('sha256', $token),
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'room_number' => $room->room_number,
            'qr_url' => config('app.guest_url') . '/guest/' . $token,
        ]);
    }

    // تعطيل غرفة
    public function deactivate($id)
    {
        $room = Room::findOrFail($id);

        $room->update(['is_active' => false]);

        RoomQrCode::where('room_id', $room->id)
            ->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'تم تعطيل الغرفة ورموزها.',
        ]);
    }
}