<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('provider_code');
            $table->string('service_code');
            $table->string('idempotency_key');
            $table->string('customer_name');
            $table->string('customer_email');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('persons');
            $table->enum('status', ['pending', 'confirmed', 'rejected', 'cancelled'])->default('pending');
            $table->timestamps();

            $table->unique(['provider_code', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_bookings');
    }
};
