<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The address of the main admin account created by AdminSeeder.
     */
    private const MAIN_ADMIN_EMAIL = 'admin@smartjourney.test';

    /**
     * Mark the main admin, who alone may promote tourists and remove admins.
     * An existing seeded main admin gets the flag here, so no manual step is needed.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_main_admin')->default(false)->after('role');
        });

        DB::table('users')
            ->where('email', self::MAIN_ADMIN_EMAIL)
            ->where('role', 'admin')
            ->update(['is_main_admin' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_main_admin');
        });
    }
};
