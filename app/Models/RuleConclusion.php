<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Cast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RuleConclusion extends Model
{
    use HasFactory;

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'conclusion_value' => 'json',
        ];
    }

    /**
     * Get the rule that owns this conclusion.
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }
}
