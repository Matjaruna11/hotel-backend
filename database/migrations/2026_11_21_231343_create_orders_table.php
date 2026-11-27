<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
        $table->string('order_number')->unique();

            $table->foreignId('room_id')
                ->constrained('rooms')
                ->restrictOnDelete();

            $table->string('guest_token_hash', 64);

            $table->string('status', 30)->default('new');

            $table->decimal('total_amount', 10, 2)->default(0);

            $table->char('currency', 3)->default('SAR');

            $table->string('guest_locale', 5)->default('ar');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['room_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
