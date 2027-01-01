<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserResetPasswordRequest;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Http\Resources\Admin\UserResource;
use App\QueryFilters\UserFilter;
use App\Services\Users\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Admin - Users',
    description: 'Admin endpoints for managing users'
)]

class AdminUserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    #[OA\Get(
        path: '/api/admin/users',
        operationId: 'adminGetUsers',
        summary: 'Get all users',
        description: 'Retrieve a paginated list of users.',
        security: [['sanctum' => []]],
        tags: ['Admin - Users'],
        parameters: [
            new OA\Parameter(
                name: 'page',
                description: 'Page number',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    default: 1,
                    minimum: 1,
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Users retrieved successfully'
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
                response: 422,
                description: 'Validation errors'
            ),
        ]
    )]
    public function index(UserFilter $filters): AnonymousResourceCollection
    {
        $users = $this->userService->paginate($filters);

        return UserResource::collection($users);
    }

    #[OA\Get(
        path: '/api/admin/users/{id}',
        operationId: 'adminGetUser',
        summary: 'Get user by ID',
        description: 'Retrieve a specific user by their ID.',
        security: [['sanctum' => []]],
        tags: ['Admin - Users'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'The ID of the user',
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'User retrieved successfully'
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
                response: 404,
                description: 'User not found'
            ),
        ]
    )]
    public function show(int $id): UserResource
    {
        $user = $this->userService->getUserById($id);

        return new UserResource($user);
    }

    #[OA\Post(
        path: '/api/admin/users',
        operationId: 'adminCreateUser',
        summary: 'Create a new user',
        security: [['sanctum' => []]],
        tags: ['Admin - Users'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['first_name', 'last_name', 'phone', 'password'],
                properties: [
                    new OA\Property(property: 'first_name', type: 'string', example: 'Ahmad'),
                    new OA\Property(property: 'last_name', type: 'string', example: 'Ali'),
                    new OA\Property(property: 'phone', type: 'string', example: '0991234567'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
                    new OA\Property(property: 'password', type: 'string', example: 'password123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', example: 'password123'),
                    new OA\Property(property: 'avatar', type: 'string', nullable: true),
                    new OA\Property(property: 'preferred_language', type: 'string', example: 'ar'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'User created successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Validation errors'),
        ]
    )]
    public function store(UserStoreRequest $request): JsonResponse
    {
        $user = $this->userService->createUser($request->validated());

        return response()->json([
            'message' => 'User created successfully',
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * @return array{message: string, user: UserResource}
     */
    #[OA\Put(
        path: '/api/admin/users/{id}',
        operationId: 'adminUpdateUser',
        summary: 'Update an existing user',
        security: [['sanctum' => []]],
        tags: ['Admin - Users'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'first_name', type: 'string'),
                    new OA\Property(property: 'last_name', type: 'string'),
                    new OA\Property(property: 'phone', type: 'string'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
                    new OA\Property(property: 'avatar', type: 'string', nullable: true),
                    new OA\Property(property: 'preferred_language', type: 'string', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'User updated successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'User not found'),
            new OA\Response(response: 422, description: 'Validation errors'),
        ]
    )]
    public function update(UserUpdateRequest $request, int $id): array
    {
        $user = $this->userService->updateUser($id, $request->validated());

        return [
            'message' => 'User updated successfully',
            'user' => new UserResource($user),
        ];
    }

    #[OA\Delete(
        path: '/api/admin/users/{id}',
        operationId: 'adminDeleteUser',
        summary: 'Delete a user',
        security: [['sanctum' => []]],
        tags: ['Admin - Users'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'User deleted successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'User not found'),
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $this->userService->deleteUser($id);

        return response()->json([
            'message' => 'User deleted successfully',
        ]);
    }

    #[OA\Post(
        path: '/api/admin/users/{id}/restore',
        operationId: 'adminRestoreUser',
        summary: 'Restore a deleted user',
        description: 'Restore a previously soft-deleted user.',
        security: [['sanctum' => []]],
        tags: ['Admin - Users'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'User restored successfully'
            ),
            new OA\Response(
                response: 404,
                description: 'User not found or not deleted'
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden'
            ),
        ]
    )]
    public function restore(int $id): JsonResponse
    {
        $this->userService->restoreUser($id);

        return response()->json([
            'message' => 'User restored successfully',
        ]);
    }

    #[OA\Post(
        path: '/api/admin/users/{id}/reset-password',
        operationId: 'adminResetUserPassword',
        summary: 'Reset user password',
        description: 'Reset the password of an existing user.',
        security: [['sanctum' => []]],
        tags: ['Admin - Users'],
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
                required: ['password', 'password_confirmation'],
                properties: [
                    new OA\Property(
                        property: 'password',
                        type: 'string',
                        example: 'NewPassword123'
                    ),
                    new OA\Property(
                        property: 'password_confirmation',
                        type: 'string',
                        example: 'NewPassword123'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Password reset successfully'
            ),
            new OA\Response(
                response: 404,
                description: 'User not found'
            ),
            new OA\Response(
                response: 422,
                description: 'Validation errors'
            ),
        ]
    )]
    public function resetPassword(UserResetPasswordRequest $request, int $id): JsonResponse
    {
        $this->userService->resetPassword(
            $id,
            $request->validated()['password']
        );

        return response()->json([
            'message' => 'User password reset successfully',
        ]);
    }
}
