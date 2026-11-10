<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiagnosticQuestion extends Model
{
    protected $fillable = [
        'field_key',
        'label',
        'description',
        'input_type',
        'step',
        'sort_order',
        'is_required',
        'is_active',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function options(): HasMany
    {
        return $this->hasMany(DiagnosticQuestionOption::class);
    }

    public function activeOptions(): HasMany
    {
        return $this->hasMany(DiagnosticQuestionOption::class)
            ->where('is_active', true)
            ->orderBy('sort_order');
    }
}
