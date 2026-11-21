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
        Schema::create('provider_integrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->unique()->constrained('provider_profiles')->cascadeOnDelete();
            $table->string('base_url');
            $table->string('status_path');
            $table->string('cancel_path')->nullable();
            $table->text('auth_token');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('provider_integrations');
    }
};
