<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookStoreRequest;
use App\Http\Requests\Admin\BookUpdateRequest;
use App\Http\Resources\Admin\BookResource;
use App\QueryFilters\BookFilter;
use App\Services\Books\BookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Admin - Books',
    description: 'API Endpoints for Managing Books'
)]

class AdminBookController extends Controller
{
    public function __construct(
        protected BookService $bookService
    ) {}

    #[OA\Get(
        path: '/api/admin/books',
        operationId: 'adminGetBooks',
        summary: 'Get all books',
        description: 'Retrieve a paginated list of books with filtering and sorting.',
        security: [['sanctum' => []]],
        tags: ['Admin - Books'],
        parameters: [
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                description: 'Page number',
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    default: 1
                )
            ),

            new OA\Parameter(
                name: 'filter[title]',
                in: 'query',
                required: false,
                description: 'Search books by title',
                schema: new OA\Schema(
                    type: 'string'
                )
            ),

            new OA\Parameter(
                name: 'filter[author.name]',
                in: 'query',
                required: false,
                description: 'Search books by author name',
                schema: new OA\Schema(
                    type: 'string'
                )
            ),

            new OA\Parameter(
                name: 'filter[category.name]',
                in: 'query',
                required: false,
                description: 'Search books by category name',
                schema: new OA\Schema(
                    type: 'string'
                )
            ),

            new OA\Parameter(
                name: 'filter[author_id]',
                in: 'query',
                required: false,
                description: 'Filter books by author ID',
                schema: new OA\Schema(
                    type: 'integer'
                )
            ),

            new OA\Parameter(
                name: 'filter[category_id]',
                in: 'query',
                required: false,
                description: 'Filter books by category ID',
                schema: new OA\Schema(
                    type: 'integer'
                )
            ),

            new OA\Parameter(
                name: 'filter[price]',
                in: 'query',
                required: false,
                description: 'Filter books by exact price',
                schema: new OA\Schema(
                    type: 'number',
                    minimum: 0
                )
            ),

            new OA\Parameter(
                name: 'filter[stock_quantity]',
                in: 'query',
                required: false,
                description: 'Filter books by exact stock quantity',
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 0
                )
            ),

            new OA\Parameter(
                name: 'sort',
                in: 'query',
                required: false,
                description: 'Sort books',
                schema: new OA\Schema(
                    type: 'string',
                    default: '-id',
                    enum: [
                        'id',
                        '-id',
                        'title',
                        '-title',
                        'price',
                        '-price',
                        'stock_quantity',
                        '-stock_quantity',
                        'created_at',
                        '-created_at',
                    ]
                )
            ),
        ],

        responses: [
            new OA\Response(
                response: 200,
                description: 'Books retrieved successfully'
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid filter or sort'
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden'
            ),
            new OA\Response(
                response: 500,
                description: 'Internal Server Error'
            ),
        ]
    )]
    public function index(BookFilter $filters): AnonymousResourceCollection
    {
        $book = $this->bookService->paginate($filters);

        return BookResource::collection($book);
    }

    #[OA\Get(
        path: '/api/admin/books/{id}',
        operationId: 'adminGetBook',
        summary: 'Get book by ID',
        description: 'Retrieve book details including author, category and images.',
        security: [['sanctum' => []]],
        tags: ['Admin - Books'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Book retrieved successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Book not found'),
        ]
    )]
    public function show(int $id): BookResource
    {
        $book = $this->bookService->getBookById($id);

        return new BookResource($book);
    }

    #[OA\Post(
        path: '/api/admin/books',
        operationId: 'adminCreateBook',
        summary: 'Create a new book',
        description: 'Create a book with an existing author and category.',
        security: [['sanctum' => []]],
        tags: ['Admin - Books'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: [
                    'title',
                    'author_id',
                    'category_id',
                    'price',
                    'stock_quantity',
                ],
                properties: [
                    new OA\Property(
                        property: 'title',
                        type: 'string',
                        maxLength: 255,
                        example: 'Clean Code'
                    ),
                    new OA\Property(
                        property: 'description',
                        type: 'string',
                        nullable: true,
                        example: 'A handbook of agile software craftsmanship.'
                    ),
                    new OA\Property(
                        property: 'author_id',
                        type: 'integer',
                        example: 1
                    ),
                    new OA\Property(
                        property: 'category_id',
                        type: 'integer',
                        example: 1
                    ),
                    new OA\Property(
                        property: 'price',
                        type: 'number',
                        format: 'double',
                        minimum: 0,
                        maximum: 999999.99,
                        example: 25.50
                    ),
                    new OA\Property(
                        property: 'stock_quantity',
                        type: 'integer',
                        minimum: 0,
                        maximum: 2147483647,
                        example: 10
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Book created successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Validation errors'),
        ]
    )]
    public function store(BookStoreRequest $request): JsonResponse
    {
        $book = $this->bookService->createBook($request->validated());

        return response()->json([
            'message' => 'Book created successfully',
            'book' => new BookResource($book),
        ], 201);
    }

    #[OA\Put(
        path: '/api/admin/books/{id}',
        operationId: 'adminUpdateBook',
        summary: 'Update an existing book',
        description: 'Update book information. All fields are optional.',
        security: [['sanctum' => []]],
        tags: ['Admin - Books'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'title',
                        type: 'string',
                        maxLength: 255,
                        example: 'Clean Code'
                    ),
                    new OA\Property(
                        property: 'description',
                        type: 'string',
                        nullable: true,
                        example: 'Updated book description.'
                    ),
                    new OA\Property(
                        property: 'author_id',
                        type: 'integer',
                        example: 1
                    ),
                    new OA\Property(
                        property: 'category_id',
                        type: 'integer',
                        example: 1
                    ),
                    new OA\Property(
                        property: 'price',
                        type: 'number',
                        format: 'double',
                        minimum: 0,
                        maximum: 999999.99,
                        example: 30.00
                    ),
                    new OA\Property(
                        property: 'stock_quantity',
                        type: 'integer',
                        minimum: 0,
                        maximum: 2147483647,
                        example: 15
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Book updated successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Book not found'),
            new OA\Response(response: 422, description: 'Validation errors'),
        ]
    )]
    public function update(BookUpdateRequest $request, int $id): JsonResponse
    {
        $book = $this->bookService->updateBook($id, $request->validated());

        return response()->json([
            'message' => 'Book updated successfully',
            'book' => new BookResource($book),
        ]);
    }

    #[OA\Delete(
        path: '/api/admin/books/{id}',
        operationId: 'adminDeleteBook',
        summary: 'Delete a book',
        description: 'Soft delete an existing book.',
        security: [['sanctum' => []]],
        tags: ['Admin - Books'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Book deleted successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Book not found'),
            new OA\Response(response: 422, description: 'Book has active loans'),
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $this->bookService->deleteBook($id);

        return response()->json([
            'message' => 'Book deleted successfully',
        ]);
    }

    #[OA\Post(
        path: '/api/admin/books/{id}/restore',
        operationId: 'adminRestoreBook',
        summary: 'Restore a deleted book',
        description: 'Restore a soft-deleted book if its author and category are not deleted.',
        security: [['sanctum' => []]],
        tags: ['Admin - Books'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Book restored successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Book not found or not deleted'),
            new OA\Response(
                response: 422,
                description: 'Cannot restore a book with a deleted author or category.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'message',
                            type: 'string',
                            example: 'Cannot restore a book with a deleted author.'
                        ),
                    ]
                )
            ),
        ]
    )]
    public function restore(int $id): JsonResponse
    {
        $this->bookService->restoreBook($id);

        return response()->json([
            'message' => 'Book restored successfully',

        ]);
    }
}
