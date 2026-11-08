<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecommendationResource extends JsonResource
{
    /**
     * Transform the recommendation into an array.
     * Laptop spec (brand/model) dimuat sebagai laptopSpec camelCase.
     * Tidak mengekspos match_score (selalu null di alur Forward Chaining).
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'laptop_spec_id' => $this->laptop_spec_id,
            'rank' => $this->rank,
            'match_reason' => $this->match_reason,
            'match_details' => $this->match_details,
            'created_at' => $this->created_at?->toISOString(),
            // Relasi laptopSpec di-normalisasi ke camelCase untuk frontend Vue
            'laptopSpec' => $this->whenLoaded('laptopSpec', function () {
                return [
                    'id' => $this->laptopSpec->id,
                    'brand' => $this->laptopSpec->brand,
                    'model' => $this->laptopSpec->model,
                    'price' => (float) $this->laptopSpec->price,
                    'processor' => $this->laptopSpec->processor,
                    'ram_gb' => (int) $this->laptopSpec->ram_gb,
                    'storage_gb' => (int) $this->laptopSpec->storage_gb,
                    'graphics' => $this->laptopSpec->graphics,
                ];
            }),
        ];
    }
}
