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
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('start_latitude', 10, 7)->nullable();
            $table->decimal('start_longitude', 10, 7)->nullable();
            $table->foreignId('transport_mode_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('anchor_service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->enum('trip_type', ['tourism', 'medical', 'educational']);
            $table->string('title');
            $table->date('start_date');
            $table->integer('duration_days');
            $table->decimal('budget', 10, 2)->nullable();
            $table->decimal('cost_min', 10, 2)->nullable();
            $table->decimal('cost_max', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
