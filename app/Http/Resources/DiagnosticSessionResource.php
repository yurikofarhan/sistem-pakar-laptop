<?php

namespace App\Http\Resources;

use App\Services\ForwardChainingExplanationService;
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
        $inferenceResult = $this->inference_result ?? [];
        $publicExplanations = app(ForwardChainingExplanationService::class)->forInferenceResult(
            $inferenceResult,
        );

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'status' => $this->status,
            'score' => $this->score,
            'input_facts' => $this->input_facts,
            'inference_result' => $this->publicInferenceResult(),
            'forward_chaining_explanations' => $publicExplanations,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'recommendations' => RecommendationResource::collection(
                $this->whenLoaded('recommendations')
            ),
        ];
    }

    /** @return array<string, mixed>|null */
    private function publicInferenceResult(): ?array
    {
        $result = $this->inference_result;
        if (! is_array($result)) {
            return $result;
        }

        unset($result['internal_provenance']);

        return $result;
    }
}
