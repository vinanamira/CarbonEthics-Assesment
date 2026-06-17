<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'customer_name'  => $this->customer_name,
            'customer_email' => $this->customer_email,
            'status'         => $this->status,
            'total_price'    => (string) $this->total_price,
            'items'          => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at'     => optional($this->created_at)?->toIso8601String(),
            'updated_at'     => optional($this->updated_at)?->toIso8601String(),
        ];
    }
}
