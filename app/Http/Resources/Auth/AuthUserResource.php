<?php

namespace App\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Database\Eloquent\Casts\Attribute;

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
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'avatar' => $this->avatar,
            'preferred_language' => $this->preferred_language,
            'role' => $this->getRoleNames()->first(),
            'created_at' => $this->created_at,
        ];
    }

     protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn () => trim(
                $this->first_name . ' ' . $this->last_name
            ),
        );
    }
}
