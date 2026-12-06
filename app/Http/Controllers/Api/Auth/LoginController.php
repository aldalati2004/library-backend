<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\Auth\LoginResource;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use OpenApi\Attributes as OA;



#[OA\Post(
    path: '/api/login',
    operationId: 'login',
    summary: 'Login user',
    description: 'Authenticate a user and generate an access token.',
    tags: ['Authentication'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['email','phone', 'password'],
            properties: [
                new OA\Property(
                    property: 'email',
                    type: 'string',
                    format: 'email',
                    example: 'radoan@example.com'
                ),
                new OA\Property(
                    property: 'phone',
                    type: 'string',
                    example: '1234567890'
                ),
                new OA\Property(
                    property: 'password',
                    type: 'string',
                    format: 'password',
                    example: 'Password123'
                ),
            ]
        )
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Login successful',
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'access_token',
                        type: 'string',
                        example: '1|your_access_token'
                    ),
                    new OA\Property(
                        property: 'token_type',
                        type: 'string',
                        example: 'Bearer'
                    ),
                ]
            )
        ),
        new OA\Response(
            response: 401,
            description: 'Invalid credentials',
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'message',
                        type: 'string',
                        example: 'Invalid credentials'
                    ),
                ]
            )
        ),
        new OA\Response(
            response: 422,
            description: 'Validation errors'
        ),
    ]
)]



class LoginController extends Controller
{
   public function login(LoginRequest $request)
{
    $data = $request->validated();

    $user = User::where('phone', $data['phone'])->first();

    if (! $user || ! Hash::check(
        $data['password'],
        $user->password
    )) {
        return response()->json([
            'message' => 'Invalid credentials',
        ], 401);
    }

    $token = $user->createToken('auth_token')->plainTextToken;

    return response()->json(
        new LoginResource([
            'access_token' => $token,
            'user' => $user,
        ]),
        200
    );
}
}
