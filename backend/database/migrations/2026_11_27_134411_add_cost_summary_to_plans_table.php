<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The last cost summary (days, legs, warnings), so reading a plan does not recalculate it.
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->json('cost_summary')->nullable()->after('cost_max');
            $table->timestamp('cost_calculated_at')->nullable()->after('cost_summary');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['cost_summary', 'cost_calculated_at']);
        });
    }
};
