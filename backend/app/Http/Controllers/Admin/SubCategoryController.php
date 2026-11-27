<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SubCategoryRequest;
use App\Http\Resources\SubCategoryResource;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class SubCategoryController extends Controller
{
    /**
     * Add a sub-category to a category.
     */
    public function store(SubCategoryRequest $request, Category $category): JsonResponse
    {
        $subCategory = $category->subCategories()->create($request->validated());

        return SubCategoryResource::make($subCategory)->response()->setStatusCode(201);
    }

    /**
     * Rename a sub-category.
     */
    public function update(SubCategoryRequest $request, SubCategory $subCategory): SubCategoryResource
    {
        $subCategory->update($request->validated());

        return SubCategoryResource::make($subCategory);
    }

    /**
     * Delete a sub-category that no provider or service template uses.
     */
    public function destroy(SubCategory $subCategory): Response
    {
        abort_if($subCategory->isInUse(), 409, 'لا يمكن حذف التصنيف الفرعي لأنه مستخدم من قبل مزودين أو قوالب خدمات.');

        $subCategory->delete();

        return response()->noContent();
    }
}
