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
        Schema::create('group_trip_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('group_trips')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('persons')->default(1);
            $table->enum('status', ['registered', 'cancelled'])->default('registered');
            $table->timestamps();

            $table->unique(['trip_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('group_trip_registrations');
    }
};
