<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Photos of a group trip; the first one is shown on its card. Credits are only for photos that need them.
     */
    public function up(): void
    {
        Schema::create('group_trip_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('group_trips')->cascadeOnDelete();
            $table->string('path');
            $table->string('author')->nullable();
            $table->string('license')->nullable();
            $table->string('license_url')->nullable();
            $table->text('source_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_trip_images');
    }
};
