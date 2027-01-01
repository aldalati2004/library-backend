<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/reset-password',
    operationId: 'resetPassword',
    summary: 'Reset password using OTP',
    description: 'Verify the OTP, update the password and revoke all existing access tokens.',
    tags: ['Authentication'],
    security: [],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: [
                'phone',
                'otp',
                'password',
                'password_confirmation',
            ],
            properties: [
                new OA\Property(
                    property: 'phone',
                    type: 'string',
                    example: '0912345678'
                ),
                new OA\Property(
                    property: 'otp',
                    type: 'string',
                    pattern: '^[0-9]{6}$',
                    example: '123456'
                ),
                new OA\Property(
                    property: 'password',
                    type: 'string',
                    format: 'password',
                    minLength: 8,
                    example: 'NewPassword@123'
                ),
                new OA\Property(
                    property: 'password_confirmation',
                    type: 'string',
                    format: 'password',
                    example: 'NewPassword@123'
                ),
            ]
        )
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Password reset successfully',
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'message',
                        type: 'string',
                        example: 'Password reset successfully.'
                    ),
                ]
            )
        ),
        new OA\Response(
            response: 422,
            description: 'Invalid OTP, expired OTP or validation errors',
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'message',
                        type: 'string',
                        example: 'Invalid or expired verification code.'
                    ),
                    new OA\Property(
                        property: 'errors',
                        type: 'object',
                        example: [
                            'otp' => [
                                'Invalid or expired verification code.',
                            ],
                        ]
                    ),
                ]
            )
        ),
        new OA\Response(
            response: 429,
            description: 'Too many requests'
        ),
    ]
)]

class ResetPasswordController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $service
    ) {}

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();

        $this->service->resetPassword(
            $data['phone'],
            $data['otp'],
            $data['password']
        );

        return response()->json([
            'message' => 'Password reset successfully.',
        ], 200);
    }
}
