<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('departure_id')->constrained('package_departures')->cascadeOnDelete();
            // pending_payment -> confirmed -> cancelled -> refunded
            $table->string('status')->default('pending_payment')->index();
            $table->decimal('total_amount', 10, 2);
            // 15-minute hold while in pending_payment.
            $table->timestamp('hold_expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
