<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'from_date' => $this->resource['from_date'],
            'to_date' => $this->resource['to_date'],

            'total_orders' => $this->resource['total_orders'],
            'orders' => $this->resource['orders'],

            'total_borrowed_books' => $this->resource['total_borrowed_books'],
            'borrowed_books' => $this->resource['borrowed_books'],
        ];
    }
}
