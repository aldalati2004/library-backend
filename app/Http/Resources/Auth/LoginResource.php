<?php

namespace App\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoginResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'message' => 'Login successful',
            'access_token' => $this->resource['access_token'],
            'token_type' => 'Bearer',
            'user' => new AuthUserResource(
                $this->resource['user']
            ),
        ];
    }
}
