<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventRegistration extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'team_id',
        'status',
        'team_size',
        'waitlisted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'waitlisted_at' => 'datetime',
        ];
    }

    // --- Связи ---

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Снимок состава (п. 8.5). */
    public function participants(): HasMany
    {
        return $this->hasMany(RegistrationParticipant::class, 'registration_id');
    }

    // --- Scopes ---

    /** Действующие регистрации: занимают места или стоят в листе ожидания. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            RegistrationStatus::Confirmed->value,
            RegistrationStatus::Waitlist->value,
        ]);
    }

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', RegistrationStatus::Confirmed->value);
    }

    /** Очередь листа ожидания — FIFO по времени постановки (п. 8.3). */
    public function scopeWaitlistOrdered(Builder $query): Builder
    {
        return $query->where('status', RegistrationStatus::Waitlist->value)
            ->orderBy('waitlisted_at');
    }

    /**
     * Снимок состава (п. 8.5): заменяет участников регистрации текущим
     * составом команды. Пока регистрация открыта — синхронизируется;
     * при закрытии фиксируется и далее не меняется.
     */
    public function syncParticipants(Team $team): void
    {
        $members = $team->activeMemberships()->get(['user_id', 'joined_at']);

        $this->participants()->delete();

        $this->participants()->createMany(
            $members->map(fn (TeamMembership $membership): array => [
                'user_id' => $membership->user_id,
                'joined_team_at' => $membership->joined_at,
            ])->all(),
        );
    }
}
