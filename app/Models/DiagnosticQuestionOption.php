<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiagnosticQuestionOption extends Model
{
    protected $fillable = [
        'diagnostic_question_id',
        'value',
        'label',
        'hint',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(DiagnosticQuestion::class);
    }
}
