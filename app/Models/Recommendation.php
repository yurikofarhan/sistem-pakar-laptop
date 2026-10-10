<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Cast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recommendation extends Model
{
    use HasFactory;

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'match_score' => 'decimal:2',
            'rank' => 'integer',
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
