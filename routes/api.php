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



// عرض جميع الخدمات والفئات والمنتجات
Route::get('/services', [CatalogController::class, 'index']);

// عرض خدمة محددة
Route::get('/services/{slug}', [CatalogController::class, 'show']);

// خدمات النزيل
Route::post('/guest/orders', [GuestOrderController::class, 'store']);
Route::get('/guest/orders/{orderNumber}', [GuestOrderController::class, 'track']);
Route::get('/guest/rooms/{token}', [RoomQrController::class, 'verify']);

// تسجيل دخول الإدارة
Route::post('/admin/login', [AdminAuthController::class, 'login']);

// روابط الإدارة المحمية
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {

    // الموظفين والصلاحيات
    Route::get('/users', [AdminUserController::class, 'index']);
    Route::post('/users', [AdminUserController::class, 'store']);
    Route::put('/users/{id}', [AdminUserController::class, 'update']);


    Route::post('/logout', [AdminAuthController::class, 'logout']);
    Route::get('/me', [AdminAuthController::class, 'me']);

    // الطلبات
    Route::get('/orders', [AdminOrderController::class, 'index']);
    Route::get('/orders/{id}', [AdminOrderController::class, 'show']);
    Route::patch('/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);

    // الخدمات والفئات والمنتجات
    Route::get('/services', [AdminServiceController::class, 'services']);
    Route::post('/services', [AdminServiceController::class, 'storeService']);
    Route::put('/services/{id}', [AdminServiceController::class, 'updateService']);

    Route::post('/categories', [AdminServiceController::class, 'storeCategory']);
    Route::put('/categories/{id}', [AdminServiceController::class, 'updateCategory']);

    Route::post('/products', [AdminServiceController::class, 'storeProduct']);
    Route::put('/products/{id}', [AdminServiceController::class, 'updateProduct']);

    // الغرف وQR
    Route::get('/rooms', [AdminRoomController::class, 'index']);
    Route::post('/rooms', [AdminRoomController::class, 'store']);
    Route::put('/rooms/{id}', [AdminRoomController::class, 'update']);
    Route::post('/rooms/{id}/qr', [AdminRoomController::class, 'generateQr']);
    Route::patch('/rooms/{id}/deactivate', [AdminRoomController::class, 'deactivate']);
});


// بيانات المستخدم المسجل دخوله
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
