<?php

namespace App\Http\Resources\User;

use App\Models\LoanItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LoanItem
 */
class LoanItemResource extends JsonResource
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
            'book_id' => $this->book_id,

            'book_title' => $this->whenLoaded(
                'book',
                fn () => $this->book?->title
            ),

            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'subtotal' => $this->quantity * $this->unit_price,
            'return_date' => $this->return_date,
            'returned_at' => $this->returned_at,
        ];
    }
}
