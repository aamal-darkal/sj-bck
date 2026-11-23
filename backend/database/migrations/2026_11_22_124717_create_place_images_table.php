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
        Schema::create('place_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('place_id')->constrained('public_places')->cascadeOnDelete();
            $table->string('path');
            $table->string('author');
            $table->string('license');
            $table->string('license_url')->nullable();
            $table->string('source_url');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['place_id', 'path']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('place_images');
    }
};
