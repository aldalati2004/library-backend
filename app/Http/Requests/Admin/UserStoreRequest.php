<?php

namespace App\Http\Requests\Admin;

use App\Services\Users\UserService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @phpstan-import-type UserStoreData from UserService
 *
 * @method ($key is null ? UserStoreData : mixed) validated(array<string>|int|string|null $key = null, mixed $default = null)
 */
class UserStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],

            'last_name' => ['required', 'string', 'max:100'],

            'phone' => [
                'required',
                'string',
                'regex:/\A09[0-9]{8}\z/',
                'unique:users,phone',
            ],

            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],

            'password' => ['required', 'string', 'min:8', 'confirmed'],

            'avatar' => ['nullable', 'string', 'max:255'],

            'preferred_language' => ['sometimes', 'required', 'string', 'max:5'],
        ];
    }
}
