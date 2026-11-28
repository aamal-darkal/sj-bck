<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CHECK_NAME = 'ratings_one_target_check';

    /**
     * One rating per tourist and target, rating counts, admin moderation of comments,
     * and complaints that always point at a service.
     *
     * Places and services with ratings or complaints are never deleted (see isInUse()), so the
     * foreign keys restrict deletes instead of cascading and leaving stale averages behind.
     * Duplicate ratings keep the newest one; complaints without a service (seed data only) are removed.
     */
    public function up(): void
    {
        $this->removeDuplicateRatings('place_id');
        $this->removeDuplicateRatings('service_id');
        DB::table('complaints')->whereNull('service_id')->delete();

        Schema::table('ratings', function (Blueprint $table) {
            $table->dropForeign(['place_id']);
            $table->dropForeign(['service_id']);
        });

        Schema::table('ratings', function (Blueprint $table) {
            $table->foreign('place_id')->references('id')->on('public_places')->restrictOnDelete();
            $table->foreign('service_id')->references('id')->on('services')->restrictOnDelete();
            $table->unique(['user_id', 'place_id']);
            $table->unique(['user_id', 'service_id']);
            $table->timestamp('hidden_at')->nullable();
            $table->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();
        });

        if ($this->supportsCheckConstraints()) {
            DB::statement('ALTER TABLE ratings ADD CONSTRAINT '.self::CHECK_NAME.' CHECK ((place_id IS NULL) <> (service_id IS NULL))');
        }

        Schema::table('complaints', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
        });

        Schema::table('complaints', function (Blueprint $table) {
            $table->unsignedBigInteger('service_id')->nullable(false)->change();
            $table->foreign('service_id')->references('id')->on('services')->restrictOnDelete();
        });

        foreach (['services' => 'service_id', 'public_places' => 'place_id'] as $targets => $column) {
            Schema::table($targets, function (Blueprint $table) {
                $table->unsignedInteger('ratings_count')->default(0)->after('avg_rating');
            });

            $ratings = "from ratings where ratings.{$column} = {$targets}.id";

            DB::table($targets)->update([
                'ratings_count' => DB::raw("(select count(*) {$ratings})"),
                'avg_rating' => DB::raw("coalesce((select round(avg(stars), 2) {$ratings}), 0)"),
            ]);
        }
    }

    /**
     * Removed duplicate ratings and complaints without a service are not restored.
     */
    public function down(): void
    {
        foreach (['services', 'public_places'] as $targets) {
            Schema::table($targets, function (Blueprint $table) {
                $table->dropColumn('ratings_count');
            });
        }

        Schema::table('complaints', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
        });

        Schema::table('complaints', function (Blueprint $table) {
            $table->unsignedBigInteger('service_id')->nullable()->change();
            $table->foreign('service_id')->references('id')->on('services')->nullOnDelete();
        });

        if ($this->supportsCheckConstraints()) {
            DB::statement('ALTER TABLE ratings DROP CHECK '.self::CHECK_NAME);
        }

        if (! Schema::hasIndex('ratings', 'ratings_user_id_foreign')) {
            Schema::table('ratings', function (Blueprint $table) {
                $table->index('user_id', 'ratings_user_id_foreign');
            });
        }

        Schema::table('ratings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hidden_by');
            $table->dropColumn('hidden_at');
            $table->dropForeign(['place_id']);
            $table->dropForeign(['service_id']);
            $table->dropUnique(['user_id', 'place_id']);
            $table->dropUnique(['user_id', 'service_id']);
        });

        Schema::table('ratings', function (Blueprint $table) {
            $table->foreign('place_id')->references('id')->on('public_places')->cascadeOnDelete();
            $table->foreign('service_id')->references('id')->on('services')->cascadeOnDelete();
        });
    }

    private function removeDuplicateRatings(string $column): void
    {
        $newest = DB::table('ratings')
            ->whereNotNull($column)
            ->groupBy('user_id', $column)
            ->havingRaw('count(*) > 1')
            ->selectRaw("user_id, {$column}, max(id) as keep_id")
            ->get();

        foreach ($newest as $group) {
            DB::table('ratings')
                ->where('user_id', $group->user_id)
                ->where($column, $group->{$column})
                ->where('id', '!=', $group->keep_id)
                ->delete();
        }
    }

    private function supportsCheckConstraints(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
