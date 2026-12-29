<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Number of seats held by this booking (released on cancel).
            $table->unsignedInteger('seats')->default(1)->after('status');
            // Traveller form data captured at hold time.
            $table->json('traveler_details')->nullable()->after('seats');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['seats', 'traveler_details']);
        });
    }
};
