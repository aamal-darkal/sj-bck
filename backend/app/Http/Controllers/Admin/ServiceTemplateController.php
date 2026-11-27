<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexServiceTemplatesRequest;
use App\Http\Requests\Admin\ServiceTemplateRequest;
use App\Http\Resources\ServiceTemplateResource;
use App\Models\ServiceTemplate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ServiceTemplateController extends Controller
{
    /**
     * List templates, optionally for one category, with field and service counts.
     */
    public function index(IndexServiceTemplatesRequest $request): AnonymousResourceCollection
    {
        $templates = ServiceTemplate::query()
            ->with(['category', 'subCategory'])
            ->withCount(['fields', 'services'])
            ->when($request->validated('category_id'), fn (Builder $query, int $categoryId) => $query->where('category_id', $categoryId))
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        return ServiceTemplateResource::collection($templates);
    }

    /**
     * Show a template with its fields in order.
     */
    public function show(ServiceTemplate $serviceTemplate): ServiceTemplateResource
    {
        return ServiceTemplateResource::make($this->loadDetails($serviceTemplate));
    }

    public function store(ServiceTemplateRequest $request): JsonResponse
    {
        $template = ServiceTemplate::create($request->validated());

        return ServiceTemplateResource::make($this->loadDetails($template))->response()->setStatusCode(201);
    }

    public function update(ServiceTemplateRequest $request, ServiceTemplate $serviceTemplate): ServiceTemplateResource
    {
        $serviceTemplate->update($request->validated());

        return ServiceTemplateResource::make($this->loadDetails($serviceTemplate));
    }

    /**
     * Delete a template that no service uses.
     */
    public function destroy(ServiceTemplate $serviceTemplate): Response
    {
        abort_if($serviceTemplate->isInUse(), 409, 'لا يمكن حذف القالب لأن مزودين أنشؤوا خدمات منه.');

        $serviceTemplate->delete();

        return response()->noContent();
    }

    private function loadDetails(ServiceTemplate $template): ServiceTemplate
    {
        return $template->load(['category', 'subCategory', 'fields' => fn ($query) => $query->withExists('values')])
            ->loadCount(['fields', 'services']);
    }
}
