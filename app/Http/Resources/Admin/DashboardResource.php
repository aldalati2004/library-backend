<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        return [
            'statistics' => $this->resource['statistics'],

            'borrowing_activity' => $this->resource['borrowing_activity'],

            'order_status' => $this->resource['order_status'],

            'recent_orders' => LoanResource::collection(
                $this->resource['recent_orders']
            ),

        ];
    }
}
