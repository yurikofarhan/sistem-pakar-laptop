<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Cast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RuleConclusion extends Model
{
    use HasFactory;

    protected $fillable = [
        'rule_id',
        'conclusion_code',
        'conclusion_value',
    ];

    protected $casts = [
        'conclusion_value' => 'json',
    ];

    protected $attributes = [
        'conclusion_code' => '',
    ];

    /**
     * Get the rule that owns this conclusion.
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }
}
