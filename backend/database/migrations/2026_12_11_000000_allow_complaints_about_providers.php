<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A complaint without a service is about the provider as a whole.
     */
    public function up(): void
    {
        $this->setServiceNullable(true);
    }

    /**
     * Complaints about providers cannot be kept once a service is required again.
     */
    public function down(): void
    {
        DB::table('complaints')->whereNull('service_id')->delete();

        $this->setServiceNullable(false);
    }

    private function setServiceNullable(bool $nullable): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
        });

        Schema::table('complaints', function (Blueprint $table) use ($nullable) {
            $table->unsignedBigInteger('service_id')->nullable($nullable)->change();
            $table->foreign('service_id')->references('id')->on('services')->restrictOnDelete();
        });
    }
};
