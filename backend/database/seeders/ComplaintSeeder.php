<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\ComplaintReason;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ComplaintSeeder extends Seeder
{
    private const STATUSES = ['open' => 6, 'resolved' => 5, 'rejected' => 4];

    /**
     * Add the demo complaints once.
     */
    public function run(): void
    {
        $tourists = TouristSeeder::tourists();

        if (Complaint::whereIn('user_id', $tourists->modelKeys())->exists()) {
            return;
        }

        $texts = require database_path('seeders/data/demo_texts.php');
        $reasons = require database_path('seeders/data/complaint_reasons.php');
        $reasonIds = ComplaintReason::pluck('id', 'label');
        $admin = User::where('email', AdminSeeder::EMAIL)->sole();
        $providers = array_values(array_filter(
            ProviderSeeder::profiles(),
            fn (ProviderProfile $provider): bool => $provider->account_status === 'approved',
        ));

        DB::transaction(function () use ($tourists, $texts, $reasons, $reasonIds, $admin, $providers): void {
            $reasonCodes = array_keys($reasons);
            $index = 0;

            foreach (self::STATUSES as $status => $count) {
                for ($number = 0; $number < $count; $number++, $index++) {
                    $provider = $providers[$index * 5 % count($providers)];
                    $services = $provider->services()->publiclyVisible()->orderBy('id')->pluck('id');
                    $reasonCode = $reasonCodes[$index % count($reasonCodes)];
                    $sentAt = now()->subDays(3 + $index);

                    $factory = match ($status) {
                        'resolved' => Complaint::factory()->resolvedBy($admin),
                        'rejected' => Complaint::factory()->rejectedBy($admin),
                        default => Complaint::factory(),
                    };

                    $factory->create([
                        'user_id' => $tourists[$index % $tourists->count()]->id,
                        'provider_id' => $provider->id,
                        'service_id' => $services[$index % $services->count()],
                        'reason_id' => $reasonIds[$reasons[$reasonCode]],
                        'text' => $texts['complaints'][$reasonCode][intdiv($index, count($reasonCodes))],
                        'created_at' => $sentAt,
                        'updated_at' => $status === 'open' ? $sentAt : $sentAt->copy()->addDays(2),
                    ]);
                }
            }
        });
    }
}
