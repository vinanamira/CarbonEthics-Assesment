<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'product_id' => $this->product_id,
            'product'    => $this->whenLoaded('product', function () {
                return [
                    'id'   => $this->product->id,
                    'name' => $this->product->name,
                ];
            }),
            'qty'      => (int) $this->qty,
            'price'    => (string) $this->price,
            'subtotal' => (string) $this->subtotal,
        ];
    }
}
