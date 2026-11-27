<?php

namespace Tests\Feature\Templates;

use App\Models\Service;
use App\Models\ServiceFieldValue;
use App\Models\ServiceTemplate;
use App\Models\TemplateField;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplateFieldManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'field_key' => 'room_type',
            'label' => 'نوع الغرفة',
            'description' => null,
            'data_type' => 'select',
            'is_required' => true,
            'options' => ['مفردة', 'مزدوجة'],
            ...$overrides,
        ];
    }

    private function fillIn(TemplateField $field, string $value): void
    {
        ServiceFieldValue::create([
            'service_id' => Service::factory()->for($field->template, 'template')->create()->id,
            'field_id' => $field->id,
            'value' => $value,
        ]);
    }

    public function test_admin_adds_fields_at_the_end_of_the_template(): void
    {
        $admin = User::factory()->admin()->create();
        $template = ServiceTemplate::factory()->create();
        TemplateField::factory()->for($template, 'template')->create(['sort_order' => 4]);

        $this->actingAs($admin)
            ->postJson(route('admin.service-templates.fields.store', $template), $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.sort_order', 5)
            ->assertJsonPath('data.options', ['مفردة', 'مزدوجة'])
            ->assertJsonPath('data.is_in_use', false);
    }

    public function test_select_fields_need_options_and_other_types_drop_them(): void
    {
        $admin = User::factory()->admin()->create();
        $template = ServiceTemplate::factory()->create();

        $this->actingAs($admin)
            ->postJson(route('admin.service-templates.fields.store', $template), $this->payload(['options' => []]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('options');

        $this->actingAs($admin)
            ->postJson(route('admin.service-templates.fields.store', $template), $this->payload(['options' => ['أ', 'أ']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('options.0');

        $this->actingAs($admin)
            ->postJson(route('admin.service-templates.fields.store', $template), $this->payload(['field_key' => 'capacity', 'data_type' => 'number']))
            ->assertCreated()
            ->assertJsonPath('data.options', null);
    }

    public function test_field_keys_are_snake_case_and_unique_within_the_template(): void
    {
        $admin = User::factory()->admin()->create();
        $field = TemplateField::factory()->create(['field_key' => 'room_type']);

        $this->actingAs($admin)
            ->postJson(route('admin.service-templates.fields.store', $field->template), $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('field_key');

        $this->actingAs($admin)
            ->postJson(route('admin.service-templates.fields.store', $field->template), $this->payload(['field_key' => 'Room Type']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('field_key');

        $this->actingAs($admin)
            ->postJson(route('admin.service-templates.fields.store', ServiceTemplate::factory()->create()), $this->payload())
            ->assertCreated();
    }

    public function test_unused_field_can_change_key_and_type(): void
    {
        $field = TemplateField::factory()->select()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->putJson(route('admin.template-fields.update', $field), $this->payload(['field_key' => 'beds', 'data_type' => 'number']))
            ->assertOk()
            ->assertJsonPath('data.field_key', 'beds')
            ->assertJsonPath('data.options', null);
    }

    public function test_field_used_by_services_keeps_its_key_type_and_used_options(): void
    {
        $admin = User::factory()->admin()->create();
        $field = TemplateField::factory()->select(['مفردة', 'مزدوجة', 'جناح'])->create(['field_key' => 'room_type']);
        $this->fillIn($field, 'مزدوجة');

        $this->actingAs($admin)
            ->putJson(route('admin.template-fields.update', $field), $this->payload(['field_key' => 'kind', 'options' => ['مفردة', 'مزدوجة']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('field_key');

        $this->actingAs($admin)
            ->putJson(route('admin.template-fields.update', $field), $this->payload(['data_type' => 'text']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('data_type');

        $this->actingAs($admin)
            ->putJson(route('admin.template-fields.update', $field), $this->payload(['options' => ['مفردة']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('options');

        $this->actingAs($admin)
            ->putJson(route('admin.template-fields.update', $field), $this->payload(['label' => 'فئة الغرفة', 'options' => ['مزدوجة', 'عائلية']]))
            ->assertOk()
            ->assertJsonPath('data.label', 'فئة الغرفة')
            ->assertJsonPath('data.is_in_use', true);
    }

    public function test_field_used_by_services_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $used = TemplateField::factory()->create();
        $this->fillIn($used, 'قيمة');
        $unused = TemplateField::factory()->create();

        $this->actingAs($admin)->deleteJson(route('admin.template-fields.destroy', $used))->assertConflict();
        $this->actingAs($admin)->deleteJson(route('admin.template-fields.destroy', $unused))->assertNoContent();

        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }

    public function test_admin_reorders_all_fields_of_a_template(): void
    {
        $admin = User::factory()->admin()->create();
        $template = ServiceTemplate::factory()->create();
        [$first, $second, $third] = TemplateField::factory()->for($template, 'template')->count(3)->sequence(
            ['sort_order' => 0], ['sort_order' => 1], ['sort_order' => 2],
        )->create();

        $this->actingAs($admin)
            ->putJson(route('admin.service-templates.field-order.update', $template), ['field_ids' => [$third->id, $first->id, $second->id]])
            ->assertOk()
            ->assertJsonPath('data.fields.0.id', $third->id)
            ->assertJsonPath('data.fields.2.id', $second->id);

        $this->actingAs($admin)
            ->putJson(route('admin.service-templates.field-order.update', $template), ['field_ids' => [$first->id, $second->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('field_ids');

        $this->actingAs($admin)
            ->putJson(route('admin.service-templates.field-order.update', $template), [
                'field_ids' => [$first->id, $second->id, TemplateField::factory()->create()->id],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('field_ids.2');
    }

    public function test_template_details_mark_fields_in_use(): void
    {
        $template = ServiceTemplate::factory()->create();
        $used = TemplateField::factory()->for($template, 'template')->create(['sort_order' => 0]);
        TemplateField::factory()->for($template, 'template')->create(['sort_order' => 1]);
        $this->fillIn($used, 'قيمة');

        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('admin.service-templates.show', $template))
            ->assertOk()
            ->assertJsonPath('data.fields.0.is_in_use', true)
            ->assertJsonPath('data.fields.1.is_in_use', false);
    }

    public function test_non_admins_cannot_manage_fields(): void
    {
        $field = TemplateField::factory()->create();
        $tourist = User::factory()->tourist()->create();

        $this->actingAs($tourist)->deleteJson(route('admin.template-fields.destroy', $field))->assertForbidden();
        $this->actingAs($tourist)->postJson(route('admin.service-templates.fields.store', $field->template), $this->payload())
            ->assertForbidden();

        $this->assertModelExists($field);
    }
}
