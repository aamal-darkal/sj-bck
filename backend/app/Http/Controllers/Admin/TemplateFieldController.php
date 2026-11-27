<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TemplateFieldRequest;
use App\Http\Resources\TemplateFieldResource;
use App\Models\ServiceTemplate;
use App\Models\TemplateField;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class TemplateFieldController extends Controller
{
    /**
     * Add a field at the end of the template.
     */
    public function store(TemplateFieldRequest $request, ServiceTemplate $serviceTemplate): JsonResponse
    {
        $field = $serviceTemplate->fields()->create([
            ...$this->attributes($request),
            'sort_order' => ($serviceTemplate->fields()->max('sort_order') ?? -1) + 1,
        ]);

        return TemplateFieldResource::make($field->loadExists('values'))->response()->setStatusCode(201);
    }

    public function update(TemplateFieldRequest $request, TemplateField $templateField): TemplateFieldResource
    {
        $templateField->update($this->attributes($request));

        return TemplateFieldResource::make($templateField->loadExists('values'));
    }

    /**
     * Delete a field that no service has filled in.
     */
    public function destroy(TemplateField $templateField): Response
    {
        abort_if($templateField->isInUse(), 409, 'لا يمكن حذف الحقل لأن خدمات أدخلت قيماً له.');

        $templateField->delete();

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(TemplateFieldRequest $request): array
    {
        return [
            ...$request->safe()->only(['field_key', 'label', 'description', 'data_type', 'is_required']),
            'options' => $request->validated('options'),
        ];
    }
}
