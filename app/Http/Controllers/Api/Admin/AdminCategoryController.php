<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryStoreRequest;
use App\Http\Requests\Admin\CategoryUpdateRequest;
use App\Http\Resources\Admin\CategoryResource;
use App\QueryFilters\CategoryFilter;
use App\Services\Categories\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Admin - Categories',
    description: 'API Endpoints for Managing Categories'
)]

class AdminCategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    #[OA\Get(
        path: '/api/admin/categories',
        operationId: 'adminGetCategories',
        summary: 'Get all categories',
        description: 'Retrieve a paginated list of categories with filtering and sorting.',
        security: [['sanctum' => []]],
        tags: ['Admin - Categories'],
        parameters: [
            new OA\Parameter(
                name: 'filter[name]',
                in: 'query',
                required: false,
                description: 'Search categories by name',
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'sort',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    example: '-id'
                )
            ),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Categories retrieved successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 400, description: 'Invalid filter or sort'),
        ]
    )]
    public function index(CategoryFilter $filters): AnonymousResourceCollection
    {
        $categorys = $this->categoryService->paginate($filters);

        return CategoryResource::collection($categorys);
    }

    #[OA\Get(
        path: '/api/admin/categories/{id}',
        operationId: 'adminGetCategory',
        summary: 'Get category by ID',
        description: 'Retrieve a specific category by its ID.',
        security: [['sanctum' => []]],
        tags: ['Admin - Categories'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Category retrieved successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Category not found'),
        ]
    )]
    public function show(int $id): CategoryResource
    {
        $category = $this->categoryService->getCategoryById($id);

        return new CategoryResource($category);
    }

    #[OA\Post(
        path: '/api/admin/categories',
        operationId: 'adminCreateCategory',
        summary: 'Create a new category',
        description: 'Create a new book category.',
        security: [['sanctum' => []]],
        tags: ['Admin - Categories'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(
                        property: 'name',
                        type: 'string',
                        maxLength: 100,
                        example: 'Programming'
                    ),
                    new OA\Property(
                        property: 'description',
                        type: 'string',
                        nullable: true,
                        example: 'Programming and software development books.'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Category created successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Validation errors'),
        ]
    )]
    public function store(CategoryStoreRequest $request): JsonResponse
    {
        $category = $this->categoryService->createCategory($request->validated());

        return response()->json([
            'message' => 'Category created successfully',
            'category' => new CategoryResource($category),
        ], 201);
    }

    #[OA\Put(
        path: '/api/admin/categories/{id}',
        operationId: 'adminUpdateCategory',
        summary: 'Update an existing category',
        description: 'Update category information.',
        security: [['sanctum' => []]],
        tags: ['Admin - Categories'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'name',
                        type: 'string',
                        maxLength: 100,
                        example: 'Computer Science'
                    ),
                    new OA\Property(
                        property: 'description',
                        type: 'string',
                        nullable: true,
                        example: 'Updated category description.'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Category updated successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Category not found'),
            new OA\Response(response: 422, description: 'Validation errors'),
        ]
    )]
    public function update(CategoryUpdateRequest $request, int $id): JsonResponse
    {
        $category = $this->categoryService->updateCategory(
            $id,
            $request->validated()
        );

        return response()->json([
            'message' => 'Category updated successfully',
            'category' => new CategoryResource($category),
        ]);
    }

    #[OA\Delete(
        path: '/api/admin/categories/{id}',
        operationId: 'adminDeleteCategory',
        summary: 'Delete a category',
        description: 'Soft delete a category that contains no active books.',
        security: [['sanctum' => []]],
        tags: ['Admin - Categories'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Category deleted successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Category not found'),
            new OA\Response(
                response: 422,
                description: 'Cannot delete a category that contains books.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'message',
                            type: 'string',
                            example: 'Cannot delete a category that contains books.'
                        ),
                    ]
                )
            ),
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $this->categoryService->deleteCategory($id);

        return response()->json([
            'message' => 'Category deleted successfully',
        ]);
    }

    #[OA\Post(
        path: '/api/admin/categories/{id}/restore',
        operationId: 'adminRestoreCategory',
        summary: 'Restore a deleted category',
        description: 'Restore a previously soft-deleted category.',
        security: [['sanctum' => []]],
        tags: ['Admin - Categories'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Category restored successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Category not found or not deleted'),
        ]
    )]
    public function restore(int $id): JsonResponse
    {
        $this->categoryService->restoreCategory($id);

        return response()->json([
            'message' => 'Category restored successfully',
        ]);
    }
}
