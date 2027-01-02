<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\BookResource;
use App\Http\Resources\User\CategoryResource;
use App\QueryFilters\BookFilter;
use App\QueryFilters\CategoryFilter;
use App\Services\Categories\CategoryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categories
    ) {}

    public function index(CategoryFilter $filters): AnonymousResourceCollection
    {
        return CategoryResource::collection(
            $this->categories->paginate($filters)
        );
    }

    public function show(int $category): CategoryResource
    {
        return new CategoryResource(
            $this->categories->getCategoryById($category)
        );
    }

    public function books(int $category, BookFilter $filters): AnonymousResourceCollection
    {
        return BookResource::collection(
            $this->categories->getCategoryBooks($category, $filters)
        );
    }
}
