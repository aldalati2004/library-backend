<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\Auth\AuthUserResource;
use App\Services\Auth\AuthService;
use App\Services\Auth\OtpService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/register',
    operationId: 'register',
    summary: 'Register a new user',
    description: 'Omit email to register immediately. With email, submit without otp to request a code, then repeat with the same phone, email and six-digit otp.',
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
                new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
                new OA\Property(property: 'otp', type: 'string', pattern: '^[0-9]{6}$', description: 'Only on the confirmation request. Keep leading zeros.'),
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
            response: 202,
            description: 'Verification code sent. No account created yet.',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'verification_required', type: 'boolean', example: true),
                new OA\Property(property: 'expires_in', type: 'integer', example: 300),
                new OA\Property(property: 'resend_after', type: 'integer', example: 60),
            ]),
        ),
        new OA\Response(response: 429, description: 'Rate limit exceeded. See Retry-After.'),
        new OA\Response(response: 503, description: 'Verification temporarily unavailable.'),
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

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->registerUser(
            $request->validated()
        );

        if ($user === null) {
            return response()->json([
                'verification_required' => true,
                'expires_in' => OtpService::TTL,
                'resend_after' => OtpService::RESEND_AFTER,
            ], 202);
        }

        return response()->json([
            'message' => 'Account created successfully.',
            'user' => new AuthUserResource($user),
        ], 201);
    }
}
