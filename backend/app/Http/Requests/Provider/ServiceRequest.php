<?php

namespace App\Http\Requests\Provider;

use App\Enums\ActivityLevel;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\TreatmentPhase;
use App\Rules\WithinSyria;
use App\Services\ServiceFieldValueService;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Creates or edits a service. The template is chosen on creation only; the field values are checked against it.
 */
class ServiceRequest extends FormRequest
{
    public function authorize(): bool|Response
    {
        $service = $this->service();

        return $service === null ? true : Gate::inspect('manage', $service);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $template = $this->template();
        $requiresLocation = $template?->requires_location ?? false;

        return [
            'template_id' => $this->service()
                ? ['exclude']
                : ['required', 'integer', $this->availableTemplateRule()],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'pricing_unit' => ['required', Rule::in(['per_night', 'per_person', 'per_session', 'per_day', 'fixed'])],
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'latitude' => [$requiresLocation ? 'required' : 'nullable', 'required_with:longitude', 'numeric', new WithinSyria('latitude')],
            'longitude' => [$requiresLocation ? 'required' : 'nullable', 'required_with:latitude', 'numeric', new WithinSyria('longitude')],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:1', 'max:10080'],
            'activity_level' => ['nullable', Rule::enum(ActivityLevel::class)],
            'interest_ids' => ['nullable', 'array'],
            'interest_ids.*' => ['integer', 'distinct', Rule::exists('interests', 'id')->where('is_active', true)],
            'values' => ['nullable', 'array'],
            ...($template?->requiresTreatment() ? $this->treatmentRules() : []),
            ...($template ? app(ServiceFieldValueService::class)->rules($template) : []),
        ];
    }

    /**
     * The treatment as consecutive phases; a null activity means none is allowed.
     *
     * @return array<string, array<int, mixed>>
     */
    private function treatmentRules(): array
    {
        return [
            'treatment_phases' => ['required', 'array', 'list', 'max:'.TreatmentPhase::MAX_PER_SERVICE],
            'treatment_phases.*.days' => ['required', 'integer', 'between:1,365'],
            'treatment_phases.*.max_activity' => ['present', 'nullable', Rule::enum(ActivityLevel::class)],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $template = $this->template();
                $unknown = $template ? app(ServiceFieldValueService::class)->unknownKeys($template, (array) $this->input('values', [])) : [];

                if ($unknown !== []) {
                    $validator->errors()->add('values', 'حقول غير موجودة في القالب: '.implode('، ', $unknown));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $template = $this->template();

        return [
            'template_id' => 'القالب',
            'name' => 'اسم الخدمة',
            'governorate_id' => 'المحافظة',
            'treatment_phases' => 'فترة العلاج',
            'treatment_phases.*.days' => 'عدد أيام المرحلة',
            'treatment_phases.*.max_activity' => 'أعلى مستوى نشاط مسموح',
            ...($template ? app(ServiceFieldValueService::class)->attributes($template) : []),
        ];
    }

    public function service(): ?Service
    {
        return $this->route('service');
    }

    /**
     * The service's own template when editing, or the chosen one when creating (if the provider may use it).
     */
    public function template(): ?ServiceTemplate
    {
        return once(function (): ?ServiceTemplate {
            if ($this->service()) {
                return $this->service()->template->loadMissing('fields');
            }

            return ServiceTemplate::query()
                ->availableTo($this->provider())
                ->with('fields')
                ->find($this->integer('template_id'));
        });
    }

    private function provider(): ProviderProfile
    {
        return $this->user()->providerProfile;
    }

    private function availableTemplateRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! ServiceTemplate::query()->availableTo($this->provider())->whereKey($value)->exists()) {
                $fail('القالب المختار غير متاح لتصنيفك.');
            }
        };
    }
}
