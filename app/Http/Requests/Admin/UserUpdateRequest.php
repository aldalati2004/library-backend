<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserUpdateRequest extends FormRequest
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
        $userId = $this->route('id');

        return [
            'first_name' => ['sometimes', 'string', 'max:255'],

            'last_name' => ['sometimes', 'string', 'max:255'],

            'phone' => [
                'sometimes',
                'required',
                'string',
                'regex:/\A09[0-9]{8}\z/',
                Rule::unique('users', 'phone')->ignore($userId),
            ],

            'email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],

            'avatar' => ['sometimes', 'nullable', 'string', 'max:255'],

            'preferred_language' => ['sometimes', 'nullable', 'string', 'max:5'],
        ];
    }
}
