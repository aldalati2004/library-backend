<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Jobs\SendPasswordResetCode;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/forgot-password',
    operationId: 'forgotPassword',
    summary: 'Request password reset OTP',
    description: 'Send a verification code to the verified email associated with the phone number.',
    tags: ['Authentication'],
    security: [],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['phone'],
            properties: [
                new OA\Property(
                    property: 'phone',
                    type: 'string',
                    pattern: '^09[0-9]{8}$',
                    example: '0912345678'
                ),
            ]
        )
    ),
    responses: [
        new OA\Response(
            response: 202,
            description: 'Request accepted',
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'message',
                        type: 'string',
                        example: 'If an eligible account exists, a verification code will be sent.'
                    ),
                ]
            )
        ),
        new OA\Response(
            response: 422,
            description: 'Validation errors'
        ),
        new OA\Response(
            response: 429,
            description: 'Too many requests'
        ),
    ]
)]

class ForgotPasswordController extends Controller
{
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();

        SendPasswordResetCode::dispatch($data['phone']);

        return response()->json([
            'message' => 'If an eligible account exists, a verification code will be sent.',
        ], 202);
    }
}
