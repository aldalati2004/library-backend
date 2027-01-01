<?php

namespace App\Http\Requests\Admin;

use App\Services\Books\BookImageService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @phpstan-import-type BookImageStoreData from BookImageService
 *
 * @method ($key is null ? BookImageStoreData : mixed) validated(array<string>|int|string|null $key = null, mixed $default = null)
 */
class BookImageStoreRequest extends FormRequest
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
            'image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'is_primary' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
