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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->foreignId('plan_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('group_trip_id')->nullable()->constrained()->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('persons')->default(1);
            $table->decimal('quoted_price', 10, 2);
            $table->string('external_reference')->nullable();
            $table->enum('status', ['sending', 'pending', 'confirmed', 'rejected', 'cancel_requested', 'cancelled', 'failed'])->default('sending');
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->timestamp('next_poll_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
