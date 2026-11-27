<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A provider may remove the saved token without removing the whole integration.
     */
    public function up(): void
    {
        Schema::table('provider_integrations', function (Blueprint $table) {
            $table->text('auth_token')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('provider_integrations', function (Blueprint $table) {
            $table->text('auth_token')->nullable(false)->change();
        });
    }
};
