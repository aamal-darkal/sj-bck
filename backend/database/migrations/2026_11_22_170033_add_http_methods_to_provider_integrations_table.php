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
        Schema::table('provider_integrations', function (Blueprint $table) {
            $table->enum('status_method', ['GET', 'POST'])->default('GET')->after('status_path');
            $table->enum('cancel_method', ['POST', 'PUT', 'PATCH', 'DELETE'])->default('POST')->after('cancel_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('provider_integrations', function (Blueprint $table) {
            $table->dropColumn(['status_method', 'cancel_method']);
        });
    }
};
