<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamInvite extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'token_hash',
        'created_by',
        'expires_at',
        'max_uses',
        'used_count',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    // --- Связи ---

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // --- Scopes ---

    /** Действующее приглашение: не просрочено, не отозвано, лимит не исчерпан (п. 6.6). */
    public function scopeValid(Builder $query): Builder
    {
        return $query->where('expires_at', '>', now())
            ->whereNull('revoked_at')
            ->whereColumn('used_count', '<', 'max_uses');
    }

    /** Пригодность конкретного приглашения (двойная проверка после lockForUpdate). */
    public function getStatusValidAttribute(): bool
    {
        return $this->expires_at->isFuture()
            && $this->revoked_at === null
            && $this->used_count < $this->max_uses;
    }
}
