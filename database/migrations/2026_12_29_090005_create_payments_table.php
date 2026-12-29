<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('gateway');
            $table->string('trx_id');
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('pending')->index();
            $table->json('payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            // Idempotent payments: one record per gateway transaction.
            $table->unique(['gateway', 'trx_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
