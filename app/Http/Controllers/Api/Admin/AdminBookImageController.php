<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookImageStoreRequest;
use App\Http\Requests\Admin\BookImageUpdateRequest;
use App\Http\Resources\Admin\BookImageResource;
use App\Services\Books\BookImageService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Admin - Book Images',
    description: 'Manage book images'
)]
class AdminBookImageController extends Controller
{
    public function __construct(
        protected BookImageService $bookImageService
    ) {}

    #[OA\Post(
        path: '/api/admin/books/{bookId}/images',
        operationId: 'adminStoreBookImage',
        summary: 'Upload a book image',
        security: [['sanctum' => []]],
        tags: ['Admin - Book Images'],
        parameters: [
            new OA\Parameter(
                name: 'bookId',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['image'],
                    properties: [
                        new OA\Property(
                            property: 'image',
                            type: 'string',
                            format: 'binary'
                        ),
                        new OA\Property(
                            property: 'is_primary',
                            type: 'integer',
                            enum: [0, 1],
                            example: 1
                        ),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Image uploaded successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Book not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function store(BookImageStoreRequest $request, int $bookId): JsonResponse
    {
        $image = $this->bookImageService->storeImage(
            $bookId,
            $request->validated()
        );

        return (new BookImageResource($image))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Patch(
        path: '/api/admin/books/{bookId}/images/{imageId}',
        operationId: 'adminUpdateBookImage',
        summary: 'Update book image',
        description: 'Update primary image or image order. Provide at least one field.',
        security: [['sanctum' => []]],
        tags: ['Admin - Book Images'],
        parameters: [
            new OA\Parameter(
                name: 'bookId',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'imageId',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'is_primary',
                        type: 'boolean',
                        example: true
                    ),
                    new OA\Property(
                        property: 'sort_order',
                        type: 'integer',
                        minimum: 0,
                        example: 1
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Image updated successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Book or image not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function update(
        BookImageUpdateRequest $request,
        int $bookId,
        int $imageId
    ): BookImageResource {
        return new BookImageResource(
            $this->bookImageService->updateImage(
                $bookId,
                $imageId,
                $request->validated()
            )
        );
    }

    #[OA\Delete(
        path: '/api/admin/books/{bookId}/images/{imageId}',
        operationId: 'adminDeleteBookImage',
        summary: 'Delete a book image',
        security: [['sanctum' => []]],
        tags: ['Admin - Book Images'],
        parameters: [
            new OA\Parameter(
                name: 'bookId',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'imageId',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Image deleted successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Book or image not found'),
        ]
    )]
    public function destroy(int $bookId, int $imageId): JsonResponse
    {
        $this->bookImageService->deleteImage(
            $bookId,
            $imageId
        );

        return response()->json([
            'message' => 'Image deleted successfully.',
        ]);
    }
}
