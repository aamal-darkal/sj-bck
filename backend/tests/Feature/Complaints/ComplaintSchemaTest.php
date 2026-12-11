<?php

namespace Tests\Feature\Complaints;

use App\Models\Complaint;
use App\Models\ProviderProfile;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComplaintSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_complaint_may_name_no_service(): void
    {
        $complaint = Complaint::factory()->create([
            'service_id' => null,
            'provider_id' => ProviderProfile::factory()->create()->id,
        ]);

        $this->assertNull($complaint->fresh()->service_id);
    }

    public function test_a_service_with_a_complaint_still_cannot_be_deleted(): void
    {
        $service = Complaint::factory()->create()->service;

        $this->expectException(QueryException::class);

        $service->delete();
    }
}
