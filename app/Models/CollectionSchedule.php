<?php

namespace App\Models;

use App\Enums\CollectionScheduleStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Recurring NGO bulk collection route (F-14).
 */
class CollectionSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'ngo_user_id',
        'name',
        'collection_day',
        'collection_time',
        'capacity',
        'open_request',
        'status',
        'start_lat',
        'start_lng',
    ];

    protected function casts(): array
    {
        return [
            'collection_day' => 'integer',
            'capacity' => 'float',
            'open_request' => 'boolean',
            'status' => CollectionScheduleStatus::class,
            'start_lat' => 'float',
            'start_lng' => 'float',
        ];
    }

    public function ngo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ngo_user_id');
    }

    public function donors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'collection_schedule_donor', 'collection_schedule_id', 'donor_id');
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(CollectionOccurrence::class);
    }
}
