<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Cast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recommendation extends Model
{
    use HasFactory;

    protected $fillable = [
        'diagnostic_session_id',
        'laptop_spec_id',
        'rank',
        'match_reason',
        'match_score',
        'match_details',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'match_score' => 'decimal:2',
            'rank' => 'integer',
            'match_details' => 'array',
        ];
    }

    /**
     * Get the diagnostic session that owns this recommendation.
     */
    public function diagnosticSession(): BelongsTo
    {
        return $this->belongsTo(DiagnosticSession::class);
    }

    /**
     * Get the laptop spec being recommended.
     */
    public function laptopSpec(): BelongsTo
    {
        return $this->belongsTo(LaptopSpec::class);
    }
}
