<?php

namespace App\Http\Requests\Auth;

use App\Services\Auth\AuthService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @phpstan-import-type RegisterData from AuthService
 *
 * @method ($key is null ? RegisterData : mixed) validated(array<string>|int|string|null $key = null, mixed $default = null)
 */
class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $email = trim($this->input('email'));
            $this->merge(['email' => $email === '' ? null : strtolower($email)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'phone' => [
                'required',
                'string',
                'regex:/\A09[0-9]{8}\z/',
                'unique:users,phone',
            ],
            'email' => ['nullable', 'string', 'email:rfc', 'max:254', 'unique:users,email'],
            'otp' => ['nullable', Rule::prohibitedIf(! $this->filled('email')), 'string', 'regex:/\A[0-9]{6}\z/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages()
    {
        return [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'This phone number is already registered.',
            'phone.regex' => 'Please enter a valid Syrian mobile number starting with 09 and containing 10 digits.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already registered.',
            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Password confirmation does not match.',
        ];
    }
}
