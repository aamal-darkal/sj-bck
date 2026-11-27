<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * List categories with their trip types and sub-categories.
     */
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection(Category::with(['tripTypes', 'subCategories'])->orderBy('id')->get());
    }
}
