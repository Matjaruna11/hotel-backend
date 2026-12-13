<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
//تم إنشاء جدول لتخزين إعدادات الفندق (مثل كلمة مرور الواي فاي) في جدول مستقل للإعدادات (hotel_settings) 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        DB::table('hotel_settings')->insert([
            ['key' => 'wifi_ssid', 'value' => 'AlJabri_Hotel_Guest', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'wifi_password', 'value' => 'AlJabri2026', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_settings');
    }
};
