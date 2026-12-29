<?php

namespace App\Models;

use App\Enums\CollectionStopStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * A donor stop within one NGO collection run (F-14).
 */
class CollectionStop extends Model
{
    use HasFactory;

    protected $fillable = [
        'collection_occurrence_id',
        'donor_id',
        'route_order',
        'status',
        'confirmed_quantity',
        'collected_quantity',
        'check_in_at',
        'lat',
        'lng',
        'address',
    ];

    protected function casts(): array
    {
        return [
            'route_order' => 'integer',
            'status' => CollectionStopStatus::class,
            'confirmed_quantity' => 'float',
            'collected_quantity' => 'float',
            'check_in_at' => 'datetime',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(CollectionOccurrence::class, 'collection_occurrence_id');
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function verificationCode(): MorphOne
    {
        return $this->morphOne(VerificationCode::class, 'verifiable');
    }
}
