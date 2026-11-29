<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin object{product_id: int, product_name: string, product_sku: string, quantity_sold: int}
 */
class TopProductReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product_id' => $this->resource->product_id,
            'name' => $this->resource->product_name,
            'sku' => $this->resource->product_sku,
            'quantity_sold' => $this->resource->quantity_sold,
        ];
    }
}