<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Cast;
use Illuminate\Database\Eloquent\Attributes\Visible;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Visible(['id', 'user_id', 'input_facts', 'inference_result', 'status', 'score', 'laptop_spec_id', 'recommendations', 'user', 'created_at', 'updated_at'])]
class DiagnosticSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'input_facts',
        'inference_result',
        'status',
        'score',
        'laptop_spec_id',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'input_facts' => 'json',
            'inference_result' => 'json',
            'score' => 'integer',
        ];
    }

    /**
     * Get the user that owns the diagnostic session.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the laptop spec (primary recommendation) for this session.
     */
    public function laptopSpec(): BelongsTo
    {
        return $this->belongsTo(LaptopSpec::class);
    }

    /**
     * Get the recommendations for this diagnostic session.
     */
    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }
}
