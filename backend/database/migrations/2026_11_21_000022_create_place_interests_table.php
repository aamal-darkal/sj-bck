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
        Schema::create('place_interests', function (Blueprint $table) {
            $table->foreignId('place_id')->constrained('public_places')->cascadeOnDelete();
            $table->foreignId('interest_id')->constrained()->cascadeOnDelete();

            $table->primary(['place_id', 'interest_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('place_interests');
    }
};
