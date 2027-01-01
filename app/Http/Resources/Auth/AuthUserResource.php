<?php

namespace App\Http\Resources\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class AuthUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => trim($this->first_name.' '.$this->last_name),
            'phone' => $this->phone,
            'email' => $this->email,
            'avatar' => $this->avatar,
            'preferred_language' => $this->preferred_language,
            'role' => $this->getRoleNames()->first(),
            'created_at' => $this->created_at,
        ];
    }
}
