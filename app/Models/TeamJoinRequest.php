<?php

namespace App\Models;

use App\Enums\TeamJoinRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamJoinRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'team_id',
        'status',
        'decided_at',
        'decision_comment',
    ];

    protected function casts(): array
    {
        return [
            'status' => TeamJoinRequestStatus::class,
            'decided_at' => 'datetime',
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

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', TeamJoinRequestStatus::Pending);
    }
}
