<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The provider's main governorate, and each service's own: a branch may be in another one.
     */
    public function up(): void
    {
        foreach (['provider_profiles', 'services'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->foreignId('governorate_id')->nullable()->constrained()->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['services', 'provider_profiles'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropConstrainedForeignId('governorate_id');
            });
        }
    }
};
