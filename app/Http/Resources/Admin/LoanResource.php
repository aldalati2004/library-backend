<?php

namespace App\Http\Resources\Admin;

use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Loan
 */
class LoanResource extends JsonResource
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
            'user_id' => $this->user_id,

            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'first_name' => $this->user->first_name,
                'last_name' => $this->user->last_name,
                'phone' => $this->user->phone,
            ]),

            'status' => $this->status,
            'delivery_address' => $this->delivery_address,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,

            'total_amount' => $this->whenLoaded(
                'loanItems',
                fn () => $this->loanItems->sum(
                    fn ($item) => $item->quantity * $item->unit_price
                )
            ),

            'items' => LoanItemResource::collection(
                $this->whenLoaded('loanItems')
            ),

            'sent_at' => $this->sent_at,
            'received_at' => $this->received_at,
            'returned_at' => $this->returned_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
