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
        Schema::create('distance_cache', function (Blueprint $table) {
            $table->id();
            $table->enum('from_type', ['place', 'service']);
            $table->unsignedBigInteger('from_id');
            $table->enum('to_type', ['place', 'service']);
            $table->unsignedBigInteger('to_id');
            $table->decimal('distance_km', 10, 2);
            $table->decimal('duration_minutes', 8, 2)->nullable();
            $table->enum('source', ['osrm', 'haversine']);
            $table->timestamps();

            $table->unique(['from_type', 'from_id', 'to_type', 'to_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distance_cache');
    }
};
