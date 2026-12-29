<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            // Division (e.g. Chattogram, Khulna, Sylhet) used by catalog filters.
            $table->string('division')->nullable()->after('slug')->index();
            // Featured destinations surfaced on the home page (?featured=1).
            $table->boolean('is_featured')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->dropColumn(['division', 'is_featured']);
        });
    }
};
