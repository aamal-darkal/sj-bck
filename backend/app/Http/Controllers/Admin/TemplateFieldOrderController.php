<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TemplateFieldOrderRequest;
use App\Http\Resources\ServiceTemplateResource;
use App\Models\ServiceTemplate;
use Illuminate\Support\Facades\DB;

class TemplateFieldOrderController extends Controller
{
    /**
     * Reorder a template's fields to the given list of field ids.
     */
    public function update(TemplateFieldOrderRequest $request, ServiceTemplate $serviceTemplate): ServiceTemplateResource
    {
        DB::transaction(function () use ($request, $serviceTemplate): void {
            foreach ($request->validated('field_ids') as $position => $fieldId) {
                $serviceTemplate->fields()->whereKey($fieldId)->update(['sort_order' => $position]);
            }
        });

        return ServiceTemplateResource::make(
            $serviceTemplate->load(['category', 'subCategory', 'fields' => fn ($query) => $query->withExists('values')])
                ->loadCount(['fields', 'services'])
        );
    }
}
