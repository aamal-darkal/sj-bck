<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    /**
     * Create a category with the trip types it serves.
     */
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = DB::transaction(function () use ($request): Category {
            $category = Category::create($request->safe()->only('name'));
            $category->tripTypes()->createMany($request->validated('trip_types'));

            return $category;
        });

        return CategoryResource::make($category->load(['tripTypes', 'subCategories']))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Rename a category and replace its trip types.
     */
    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        DB::transaction(function () use ($request, $category): void {
            $category->update($request->safe()->only('name'));
            $category->tripTypes()->delete();
            $category->tripTypes()->createMany($request->validated('trip_types'));
        });

        return CategoryResource::make($category->load(['tripTypes', 'subCategories']));
    }

    /**
     * Delete a category that no provider or service template uses.
     */
    public function destroy(Category $category): Response
    {
        abort_if($category->isInUse(), 409, 'لا يمكن حذف التصنيف لأنه مستخدم من قبل مزودين أو قوالب خدمات.');

        $category->delete();

        return response()->noContent();
    }
}
