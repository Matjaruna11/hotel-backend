<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomQrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoomQrController extends Controller
{
    // إنشاء رمز QR جديد للغرفة
    public function generate(Request $request, $roomId)
    {
        $room = Room::findOrFail($roomId);

        if (!$room->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'الغرفة غير نشطة.',
            ], 422);
        }

        // إيقاف الرمز السابق
        RoomQrCode::where('room_id', $room->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        // إنشاء رمز عشوائي
        $token = Str::random(64);

        RoomQrCode::create([
            'room_id' => $room->id,
            'token_hash' => hash('sha256', $token),
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم إنشاء رمز الغرفة.',
            'room_number' => $room->room_number,
            'qr_url' => config('app.guest_url') . '/guest/' . $token,
        ]);
    }

 
        // التحقق من رمز الغرفة
    public function verify($token)
    {
        $qr = RoomQrCode::with('room')
            ->where('token_hash', hash('sha256', $token))
            ->where('is_active', true)
            ->first();

        if (!$qr) {
            return response()->json([
                'success' => false,
                'message' => 'رمز الغرفة غير صالح أو منتهي.',
            ], 404);
        }

        // الإبطال التلقائي عند تجاوز موعد المغادرة (12:00 ظهراً)
        if ($qr->expires_at && now()->greaterThan($qr->expires_at)) {
            $qr->update(['is_active' => false]);
            if ($qr->room) {
                $qr->room->update(['operational_status' => 'needs_cleaning']);
            }

            return response()->json([
                'success' => false,
                'expired' => true,
                'message' => 'انتهت مدة إقامتك (موعد المغادرة 12:00). يرجى التواصل مع الاستقبال في حال الرغبة بالتمديد.',
            ], 410);
        }

        if (!$qr->room || !$qr->room->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'الغرفة غير متاحة.',
            ], 404);
        }

        $qr->update([
            'last_used_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'expires_at' => $qr->expires_at?->toIso8601String(),
            'room' => [
                'id' => $qr->room->id,
                'room_number' => $qr->room->room_number,
            ],
        ]);
    }

} 
