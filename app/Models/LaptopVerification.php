<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaptopVerification extends Model
{
    protected $fillable = [
        'laptop_spec_id',
        'submitted_by',
        'reviewed_by',
        'status',
        'note',
    ];

    public function laptopSpec(): BelongsTo
    {
        return $this->belongsTo(LaptopSpec::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
