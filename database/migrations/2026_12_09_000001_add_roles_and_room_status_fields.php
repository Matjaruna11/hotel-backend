<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // تحديث عمود الدور في جدول users ليشمل الأدوار الأربعة
        //هذا الشرط يفحص نوع قاعة البيانات  قبل تنفيذ أمر MODIFY COLUMN حتى يعمل الترحيل بسلاسة على MySQL و SQLite معاً
        if (DB::getDriverName() === 'mysql') {
        DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(30) NOT NULL DEFAULT 'receptionist'");
        }

        // إضافة حالة التشغيل والنظافة والصيانة للغرف
        Schema::table('rooms', function (Blueprint $table) {
            if (!Schema::hasColumn('rooms', 'operational_status')) {
                $table->string('operational_status', 30)->default('available')->after('room_type');
            }
            if (!Schema::hasColumn('rooms', 'maintenance_notes')) {
                $table->text('maintenance_notes')->nullable()->after('operational_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn(['operational_status', 'maintenance_notes']);
        });
    }
};
