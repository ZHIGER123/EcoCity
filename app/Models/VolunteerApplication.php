<?php

namespace App\Models;

use App\Enums\VolunteerApplicationStatus;
use App\Enums\VolunteerParticipationFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'participation_format',
        'team_name',
        'activity_direction_id',
        'available_time',
        'comment',
        'status',
        'decided_at',
        'decision_comment',
        'ip',
    ];

    protected function casts(): array
    {
        return [
            'participation_format' => VolunteerParticipationFormat::class,
            'available_time' => 'array',
            'status' => VolunteerApplicationStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    // --- Связи ---

    public function direction(): BelongsTo
    {
        return $this->belongsTo(ActivityDirection::class, 'activity_direction_id');
    }

    // --- Scopes ---

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', VolunteerApplicationStatus::Pending->value);
    }

    /** Список в панели администратора: старые заявки первыми (п. 5.4). */
    public function scopeOldestFirst(Builder $query): Builder
    {
        return $query->orderBy('created_at')->orderBy('id');
    }
}
