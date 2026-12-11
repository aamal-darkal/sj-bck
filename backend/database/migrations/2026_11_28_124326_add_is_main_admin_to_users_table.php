<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The address AdminSeeder used before ADMIN_EMAIL existed.
     */
    private const FIRST_ADMIN_EMAIL = 'admin@smartjourney.test';

    /**
     * Mark the main admin, who alone may promote tourists and remove admins.
     * An existing seeded main admin gets the flag here, so no manual step is needed.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_main_admin')->default(false)->after('role');
        });

        foreach ([config('auth.main_admin.email'), self::FIRST_ADMIN_EMAIL] as $email) {
            if (DB::table('users')->where('email', $email)->where('role', 'admin')->update(['is_main_admin' => true])) {
                break;
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_main_admin');
        });
    }
};
