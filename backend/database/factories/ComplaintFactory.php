<?php

namespace Database\Factories;

use App\Models\Complaint;
use App\Models\ComplaintReason;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Complaint>
 */
class ComplaintFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->tourist(),
            'service_id' => Service::factory(),
            'provider_id' => fn (array $attributes) => Service::findOrFail($attributes['service_id'])->provider_id,
            'reason_id' => ComplaintReason::factory(),
            'text' => 'مستوى الخدمة أقل من الوصف.',
            'status' => 'open',
        ];
    }

    public function forService(Service $service): static
    {
        return $this->state(['service_id' => $service->id, 'provider_id' => $service->provider_id]);
    }

    public function aboutProvider(ProviderProfile $provider): static
    {
        return $this->state(['service_id' => null, 'provider_id' => $provider->id]);
    }

    public function resolvedBy(User $admin): static
    {
        return $this->handledBy($admin, 'resolved');
    }

    public function rejectedBy(User $admin): static
    {
        return $this->handledBy($admin, 'rejected');
    }

    private function handledBy(User $admin, string $status): static
    {
        $texts = require database_path('seeders/data/demo_texts.php');

        return $this->state([
            'status' => $status,
            'handled_by' => $admin->id,
            'admin_note' => $texts['admin_notes'][$status],
        ]);
    }
}
