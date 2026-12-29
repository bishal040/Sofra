<?php

namespace App\Models;

use App\Enums\CollectionOccurrenceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One run of an NGO collection route (F-14).
 */
class CollectionOccurrence extends Model
{
    use HasFactory;

    protected $fillable = [
        'collection_schedule_id',
        'scheduled_at',
        'confirmation_deadline',
        'confirmations_requested_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'confirmation_deadline' => 'datetime',
            'confirmations_requested_at' => 'datetime',
            'status' => CollectionOccurrenceStatus::class,
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(CollectionSchedule::class, 'collection_schedule_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(CollectionStop::class)->orderBy('route_order');
    }
}
