<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Room;
use App\Models\RoomQrCode;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HotelSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_staff_cannot_access_super_admin_routes(): void
    {
        $receptionist = User::create([
            'name' => 'Receptionist User',
            'email' => 'rec@aljabri.com',
            'password' => bcrypt('password'),
            'role' => 'receptionist',
            'is_active' => true,
        ]);

        $response = $this->actingAs($receptionist, 'sanctum')
            ->getJson('/api/admin/users');

        $response->assertStatus(403);
    }

    public function test_guest_can_create_and_track_order_with_valid_tokens(): void
    {
        $room = Room::create([
            'room_number' => '101',
            'floor' => '1',
            'operational_status' => 'occupied',
            'is_active' => true,
        ]);

        $rawToken = Str::random(64);
        RoomQrCode::create([
            'room_id' => $room->id,
            'token_hash' => hash('sha256', $rawToken),
            'is_active' => true,
        ]);

        $service = Service::create([
            'slug' => 'cafe',
            'name' => ['ar' => 'الكافيه', 'en' => 'Cafe'],
            'is_active' => true,
        ]);

        $category = Category::create([
            'service_id' => $service->id,
            'name' => ['ar' => 'مشروبات', 'en' => 'Drinks'],
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'TEST-01',
            'price' => 15.00,
            'currency' => 'SAR',
            'is_available' => true,
        ]);

        $createResponse = $this->postJson('/api/guest/orders', [
            'room_token' => $rawToken,
            'locale' => 'ar',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('success', true);

        $orderNumber = $createResponse->json('order.order_number');
        $trackingToken = $createResponse->json('tracking_token');

        $trackResponse = $this->withHeaders([
            'X-Guest-Token' => $trackingToken,
        ])->getJson("/api/guest/orders/{$orderNumber}");

        $trackResponse->assertStatus(200)
            ->assertJsonPath('order.total_amount', '30.00');
    }
}
