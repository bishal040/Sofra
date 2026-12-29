<?php

namespace App\Models;

use App\Enums\ScheduleStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Recurring donation schedule (F-03).
 */
class DonationSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'schedule_template_id',
        'recurrence_days',
        'auto_post_time',
        'safe_duration_hours',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'recurrence_days' => 'array',
            'safe_duration_hours' => 'float',
            'status' => ScheduleStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ScheduleTemplate::class, 'schedule_template_id');
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(ScheduleOccurrence::class);
    }

    /** Share of generated occurrences the donor skipped (diagram: /skipRate). */
    public function skipRate(): float
    {
        $total = $this->occurrences()->count();

        return $total === 0 ? 0.0 : round($this->occurrences()->where('status', 'skipped')->count() / $total, 2);
    }
}
