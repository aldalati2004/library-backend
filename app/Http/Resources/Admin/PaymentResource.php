<?php

namespace App\Http\Resources\Admin;

use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Loan
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'loan_id' => $this->id,
            'user_id' => $this->user_id,

            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'first_name' => $this->user->first_name,
                'last_name' => $this->user->last_name,
                'phone' => $this->user->phone,
            ]),

            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,

            'total_amount' => $this->whenLoaded(
                'loanItems',
                fn () => number_format(
                    $this->loanItems->sum(
                        fn ($item) => $item->quantity * $item->unit_price
                    ),
                    2,
                    '.',
                    ''
                )
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
