<?php

namespace App\Models;

use App\Enums\ModerationSeverity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Admin-editable automated moderation rule (F-17).
 */
class ModerationRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'rule_type',
        'threshold',
        'window_minutes',
        'keyword',
        'severity',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'threshold' => 'float',
            'window_minutes' => 'integer',
            'severity' => ModerationSeverity::class,
            'active' => 'boolean',
        ];
    }

    public function flags(): HasMany
    {
        return $this->hasMany(ModerationFlag::class);
    }
}
