<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Cast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaptopSpec extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'brand',
        'model',
        'price',
        'processor',
        'ram_gb',
        'storage_gb',
        'graphics',
        'battery_wh',
        'weight_kg',
        'is_active',
        'verification_status',
        'submitted_by',
        'verified_by',
        'verified_at',
        'verification_note',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'battery_wh' => 'decimal:2',
            'weight_kg' => 'decimal:2',
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Hanya spesifikasi terverifikasi yang boleh dipakai rekomendasi.
     */
    public function scopeVerified($query)
    {
        return $query->where('verification_status', 'verified');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(LaptopVerification::class);
    }

    /**
     * Get the diagnostic sessions that have this laptop as primary recommendation.
     */
    public function diagnosticSessions(): HasMany
    {
        return $this->hasMany(DiagnosticSession::class, 'laptop_spec_id');
    }

    /**
     * Get the recommendations for this laptop.
     */
    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }
}
