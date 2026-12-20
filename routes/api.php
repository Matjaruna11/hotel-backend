<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\RoomQrController;
use App\Http\Controllers\Api\GuestOrderController;
use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\AdminOrderController;
use App\Http\Controllers\Api\AdminServiceController;
use App\Http\Controllers\Api\AdminRoomController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AdminReportController;

// مسارات النزيل العامة
Route::get('/services', [CatalogController::class, 'index']);
Route::get('/services/{slug}', [CatalogController::class, 'show']);

Route::post('/guest/orders', [GuestOrderController::class, 'store'])->middleware('throttle:10,1');
Route::get('/guest/orders/{orderNumber}', [GuestOrderController::class, 'track'])->middleware('throttle:30,1');
Route::get('/guest/rooms/{token}', [RoomQrController::class, 'verify'])->middleware('throttle:30,1');

// جلب بيانات الواي فاي للنزيل
Route::get('/wifi-settings', function () {
    $settings = \Illuminate\Support\Facades\DB::table('hotel_settings')
        ->whereIn('key', ['wifi_ssid', 'wifi_password'])
        ->pluck('value', 'key');

    return response()->json([
        'success' => true,
        'ssid' => $settings['wifi_ssid'] ?? 'AlJabri_Hotel_Guest',
        'password' => $settings['wifi_password'] ?? 'AlJabri2026',
    ]);
});


// تسجيل دخول طاقم الفندق
Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1');

// روابط لوحة التحكم المحمية
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::post('/logout', [AdminAuthController::class, 'logout']);
    Route::get('/me', [AdminAuthController::class, 'me']);

 // تحديث إعدادات الواي فاي من لوحة الإدارة
    Route::put('/wifi-settings', function (\Illuminate\Http\Request $request) {
      $data = $request->validate([
        'ssid' => ['required', 'string', 'max:100'],
        'password' => ['required', 'string', 'min:6', 'max:100'],
      ]);

      \Illuminate\Support\Facades\DB::table('hotel_settings')->updateOrInsert(
        ['key' => 'wifi_ssid'],
        ['value' => $data['ssid'], 'updated_at' => now()]
      );
      \Illuminate\Support\Facades\DB::table('hotel_settings')->updateOrInsert(
        ['key' => 'wifi_password'],
        ['value' => $data['password'], 'updated_at' => now()]
      );

          return response()->json([
        'success' => true,
        'message' => 'تم تحديث بيانات شبكة الواي فاي بنجاح.',
      ]);
    })->middleware('admin:admin');

    // الطلبات (متاحة لجميع الأدوار الأربعة حسب اختصاص كل دور)
    Route::get('/orders', [AdminOrderController::class, 'index']);
    Route::get('/orders/{id}', [AdminOrderController::class, 'show']);
    Route::patch('/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);

    // الغرف وحالاتها (تحديث الحالة متاح للاستقبال والتدبير المنزلي والصيانة والمدير)
    Route::get('/rooms', [AdminRoomController::class, 'index']);
    Route::put('/rooms/{id}', [AdminRoomController::class, 'update']);

    // توليد QR للغرف (متاح للمدير وموظف الاستقبال فقط)
    Route::post('/rooms/{id}/qr', [AdminRoomController::class, 'generateQr'])
        ->middleware('admin:admin,receptionist');

    // عرض الخدمات
    Route::get('/services', [AdminServiceController::class, 'services']);

    // مسارات المدير العام فقط (Super Admin Only)
    Route::middleware('admin:admin')->group(function () {

       //اضفت زر حذف غرفة للمدير في لوحة الإدارة
       Route::delete('/rooms/{id}', [AdminRoomController::class, 'destroy']);

        // إدارة حسابات الموظفين والأدوار الأربعة
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::put('/users/{id}', [AdminUserController::class, 'update']);

        // إضافة وتعطيل الغرف
        Route::post('/rooms', [AdminRoomController::class, 'store']);
        Route::patch('/rooms/{id}/deactivate', [AdminRoomController::class, 'deactivate']);

        // إدارة الخدمات والفئات والأسعار
        Route::post('/services', [AdminServiceController::class, 'storeService']);
        Route::put('/services/{id}', [AdminServiceController::class, 'updateService']);
        Route::post('/categories', [AdminServiceController::class, 'storeCategory']);
        Route::put('/categories/{id}', [AdminServiceController::class, 'updateCategory']);
        Route::post('/products', [AdminServiceController::class, 'storeProduct']);
        Route::put('/products/{id}', [AdminServiceController::class, 'updateProduct']);

        // التقارير المالية والإحصائيات وتصدير CSV من الخادم
        Route::get('/reports/summary', [AdminReportController::class, 'summary']);
        Route::get('/reports/export', [AdminReportController::class, 'exportCsv']);
    });
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

//مسار تمديد الإقامة للنزيل
Route::post('/guest/rooms/{token}/extend', function (\Illuminate\Http\Request $request, $token) {
    $qr = \App\Models\RoomQrCode::with('room')
        ->where('token_hash', hash('sha256', $token))
        ->latest()
        ->first();

    if (!$qr || !$qr->room || !$qr->room->is_active || $qr->room->operational_status === 'maintenance') {
        return response()->json(['success' => false, 'message' => 'لا يمكن تمديد هذه الغرفة، يرجى مراجعة الاستقبال.'], 422);
    }

    $nights = max(1, min(7, (int) $request->input('nights', 1)));
    $baseDate = ($qr->expires_at && now()->lessThan($qr->expires_at))
        ? \Carbon\Carbon::parse($qr->expires_at)
        : now();
    $newCheckout = $baseDate->addDays($nights)->setTime(12, 0, 0);

    $qr->update([
        'is_active' => true,
        'expires_at' => $newCheckout,
    ]);
    $qr->room->update(['operational_status' => 'occupied']);

    return response()->json([
        'success' => true,
        'message' => 'تم تمديد إقامتك بنجاح وتجديد صلاحية المفتاح الذكي.',
        'expires_at' => $newCheckout->toIso8601String(),
    ]);
})->middleware('throttle:10,1');


