<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DiagnosticSessionResource extends JsonResource
{
    /**
     * Transform the diagnostic session into an array.
     * Hanya data yang dibutuhkan frontend; relasi recommendations dan
     * laptopSpec dimuat oleh caller (load dengan eager loading).
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'status' => $this->status,
            'score' => $this->score,
            'input_facts' => $this->input_facts,
            'inference_result' => $this->inference_result,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'recommendations' => RecommendationResource::collection(
                $this->whenLoaded('recommendations')
            ),
        ];
    }
}
