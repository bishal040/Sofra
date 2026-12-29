<?php

namespace App\Models;

use App\Enums\VerificationCodeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Six-digit handoff code (F-08, F-13, F-14). Max 5 attempts then locked.
 */
class VerificationCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'verifiable_type',
        'verifiable_id',
        'code',
        'type',
        'used',
        'attempts',
        'locked',
        'first_confirmed_at',
        'second_confirmed_at',
        'first_confirmer_id',
        'second_confirmer_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => VerificationCodeType::class,
            'used' => 'boolean',
            'locked' => 'boolean',
            'first_confirmed_at' => 'datetime',
            'second_confirmed_at' => 'datetime',
        ];
    }

    public function verifiable(): MorphTo
    {
        return $this->morphTo();
    }
}
