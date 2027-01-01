<?php

namespace App\Http\Requests\User;

use App\Services\Loans\LoanService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @phpstan-import-type LoanStoreData from LoanService
 *
 * @method ($key is null ? LoanStoreData : mixed) validated(array<string>|int|string|null $key = null, mixed $default = null)
 */
class LoanStoreRequest extends FormRequest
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
            'delivery_address' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array:book_id,quantity,return_date'],
            'items.*.book_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('books', 'id')
                    ->whereNull('deleted_at'),
            ],

            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
            ],

            'items.*.return_date' => [
                'required',
                'date_format:Y-m-d',
                'after:today',
            ],
        ];
    }
}
