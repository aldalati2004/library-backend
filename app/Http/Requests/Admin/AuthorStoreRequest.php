<?php

namespace App\Http\Requests\Admin;

use App\Services\Authors\AuthorService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @phpstan-import-type AuthorStoreData from AuthorService
 *
 * @method ($key is null ? AuthorStoreData : mixed) validated(array<string>|int|string|null $key = null, mixed $default = null)
 */
class AuthorStoreRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],

            'bio' => ['nullable', 'string'],
        ];
    }
}
