<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AuthorStoreRequest;
use App\Http\Requests\Admin\AuthorUpdateRequest;
use App\Http\Resources\Admin\AuthorResource;
use App\QueryFilters\AuthorFilter;
use App\Services\Authors\AuthorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Admin - Authors',
    description: 'API Endpoints for Managing Authors'
)]

class AdminAuthorController extends Controller
{
    public function __construct(
        protected AuthorService $authorService
    ) {}

    #[OA\Get(
        path: '/api/admin/authors',
        operationId: 'adminGetAuthors',
        summary: 'Get all authors',
        description: 'Retrieve a paginated list of authors with filtering and sorting.',
        security: [['sanctum' => []]],
        tags: ['Admin - Authors'],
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
                name: 'filter[name]',
                in: 'query',
                required: false,
                description: 'Search authors by name',
                schema: new OA\Schema(
                    type: 'string'
                )
            ),
            new OA\Parameter(
                name: 'sort',
                in: 'query',
                required: false,
                description: 'Sort authors by id, name or created_at. Use minus for descending order.',
                schema: new OA\Schema(
                    type: 'string',
                    default: '-id',
                    enum: [
                        'id',
                        '-id',
                        'name',
                        '-name',
                        'created_at',
                        '-created_at',
                    ]
                )
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Authors retrieved successfully'),
            new OA\Response(response: 400, description: 'Invalid filter or sort'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
        ]
    )]
    public function index(AuthorFilter $filters): AnonymousResourceCollection
    {
        $authors = $this->authorService->paginate($filters);

        return AuthorResource::collection($authors);
    }

    #[OA\Get(
        path: '/api/admin/authors/{id}',
        operationId: 'adminGetAuthor',
        summary: 'Get author by ID',
        security: [['sanctum' => []]],
        tags: ['Admin - Authors'],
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
            new OA\Response(response: 200, description: 'Author retrieved successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Author not found'),
        ]
    )]
    public function show(int $id): AuthorResource
    {
        $author = $this->authorService->getAuthorById($id);

        return new AuthorResource($author);
    }

    #[OA\Post(
        path: '/api/admin/authors',
        operationId: 'adminCreateAuthor',
        summary: 'Create a new author',
        security: [['sanctum' => []]],
        tags: ['Admin - Authors'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(
                        property: 'name',
                        type: 'string',
                        maxLength: 100,
                        example: 'Naguib Mahfouz'
                    ),
                    new OA\Property(
                        property: 'bio',
                        type: 'string',
                        nullable: true,
                        example: 'Egyptian novelist and writer.'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Author created successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Validation errors'),
        ]
    )]
    public function store(AuthorStoreRequest $request): JsonResponse
    {
        $author = $this->authorService->createAuthor(
            $request->validated()
        );

        return response()->json([
            'message' => 'Author created successfully',
            'author' => new AuthorResource($author),
        ], 201);
    }

    #[OA\Put(
        path: '/api/admin/authors/{id}',
        operationId: 'adminUpdateAuthor',
        summary: 'Update an existing author',
        description: 'Update author information.',
        security: [['sanctum' => []]],
        tags: ['Admin - Authors'],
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
                        property: 'name',
                        type: 'string',
                        maxLength: 100,
                        example: 'Naguib Mahfouz'
                    ),
                    new OA\Property(
                        property: 'bio',
                        type: 'string',
                        nullable: true,
                        example: 'Egyptian novelist and Nobel Prize winner.'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Author updated successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Author not found'),
            new OA\Response(response: 422, description: 'Validation errors'),
        ]
    )]
    public function update(AuthorUpdateRequest $request, int $id): JsonResponse
    {
        $author = $this->authorService->updateAuthor(
            $id,
            $request->validated()
        );

        return response()->json([
            'message' => 'Author updated successfully',
            'author' => new AuthorResource($author),
        ]);
    }

    #[OA\Delete(
        path: '/api/admin/authors/{id}',
        operationId: 'adminDeleteAuthor',
        summary: 'Delete an author',
        description: 'Soft delete an author that has no non-deleted books.',
        security: [['sanctum' => []]],
        tags: ['Admin - Authors'],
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
            new OA\Response(response: 200, description: 'Author deleted successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Author not found'),
            new OA\Response(
                response: 422,
                description: 'Cannot delete an author that has books.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'message',
                            type: 'string',
                            example: 'Cannot delete an author that has books.'
                        ),
                    ]
                )
            ),
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $this->authorService->deleteAuthor($id);

        return response()->json([
            'message' => 'Author deleted successfully',
        ]);
    }

    #[OA\Post(
        path: '/api/admin/authors/{id}/restore',
        operationId: 'adminRestoreAuthor',
        summary: 'Restore a deleted author',
        description: 'Restore a previously soft-deleted author.',
        security: [['sanctum' => []]],
        tags: ['Admin - Authors'],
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
            new OA\Response(response: 200, description: 'Author restored successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Author not found or not deleted'),
        ]
    )]
    public function restore(int $id): JsonResponse
    {
        $this->authorService->restoreAuthor($id);

        return response()->json([
            'message' => 'Author restored successfully',
        ]);
    }
}
