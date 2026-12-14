<?php

namespace App\Models;

use App\Enums\MembershipLeaveReason;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamMembership extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'team_id',
        'joined_at',
        'left_at',
        'leave_reason',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'leave_reason' => MembershipLeaveReason::class,
        ];
    }

    // --- Связи ---

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    // --- Scopes ---

    /** Активное членство (left_at IS NULL). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('left_at');
    }
}
