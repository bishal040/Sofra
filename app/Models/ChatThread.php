<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Claim-scoped chat thread (F-19). Read-only once the claim concludes.
 */
class ChatThread extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_id',
        'read_only',
        'closed_at',
        'retention_days',
    ];

    protected function casts(): array
    {
        return [
            'read_only' => 'boolean',
            'closed_at' => 'datetime',
            'retention_days' => 'integer',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }
}
