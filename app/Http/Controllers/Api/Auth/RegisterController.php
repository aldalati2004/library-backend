<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\Auth\AuthUserResource;
use App\Services\Auth\AuthService;
use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/register',
    operationId: 'register',
    summary: 'Register a new user',
    description: 'Create a new user account.',
    tags: ['Authentication'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['first_name', 'last_name', 'phone', 'password', 'password_confirmation'],
            properties: [
                new OA\Property(
                    property: 'first_name',
                    type: 'string',
                    example: 'Radoan'
                ),
                new OA\Property(
                    property: 'last_name',
                    type: 'string',
                    example: 'Al Dalati'
                ),
                new OA\Property(
                    property: 'phone',
                    type: 'string',
                    example: '0991234567'
                ),
                new OA\Property(
                    property: 'email',
                    type: 'string',
                    format: 'email',
                    example: 'radoan@example.com'
                ),
                new OA\Property(
                    property: 'password',
                    type: 'string',
                    format: 'password',
                    example: 'Password123'
                ),
                new OA\Property(
                    property: 'password_confirmation',
                    type: 'string',
                    format: 'password',
                    example: 'Password123'
                ),
            ]
        )
    ),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Account created successfully',
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'message',
                        type: 'string',
                        example: 'Account created successfully.'
                    ),
                    new OA\Property(
                        property: 'user',
                        type: 'object'
                    ),
                ]
            )
        ),
        new OA\Response(
            response: 422,
            description: 'Validation errors',
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'message',
                        type: 'string',
                        example: 'The given data was invalid.'
                    ),
                    new OA\Property(
                        property: 'errors',
                        type: 'object',
                        example: [
                            'phone' => ['This phone number is already registered.'],
                        ]
                    ),
                ]
            )
        ),
    ]
)]

class RegisterController extends Controller
{
    protected AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(RegisterRequest $request)
    {
        $user = $this->authService->registerUser(
            $request->validated()
        );

        return response()->json([
            'message' => 'Account created successfully.',
            'user' => new AuthUserResource($user),
        ], 201);
    }
}
