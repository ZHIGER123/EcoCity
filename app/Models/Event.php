<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_direction_id',
        'title',
        'description',
        'address',
        'starts_at',
        'ends_at',
        'registration_starts_at',
        'registration_ends_at',
        'max_participants',
        'status',
        'cancel_reason',
        'image_preview_path',
        'image_full_path',
        // Оптимистическая блокировка: версия растёт при каждом сохранении.
        'version',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
            'status' => EventStatus::class,
        ];
    }

    // --- Связи ---

    public function direction(): BelongsTo
    {
        return $this->belongsTo(ActivityDirection::class, 'activity_direction_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class)->orderBy('created_at');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /** Действующие регистрации: подтверждённые и в листе ожидания (п. 8.1). */
    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->whereIn('status', [
            RegistrationStatus::Confirmed->value,
            RegistrationStatus::Waitlist->value,
        ]);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->registrations()->where('status', RegistrationStatus::Confirmed->value);
    }

    // --- Scopes ---

    /** Черновик видит только администратор (п. 7.3). */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user?->isAdmin()) {
            return $query;
        }

        return $query->where('status', '!=', EventStatus::Draft->value);
    }

    /** Фильтр периода проведения «с — по» (п. 7.3). */
    public function scopeHeldBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q): Builder => $q->where('starts_at', '>=', $from.' 00:00:00'))
            ->when($to, fn (Builder $q): Builder => $q->where('starts_at', '<=', $to.' 23:59:59'));
    }

    /** Поиск по названию и адресу без учёта регистра (п. 7.3). */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.mb_strtolower($term).'%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->whereRaw('LOWER(title) LIKE ?', [$like])
                ->orWhereRaw('LOWER(address) LIKE ?', [$like]);
        });
    }

    /**
     * Занятые места по людям (п. 8.2): сумма размеров состава
     * подтверждённых регистраций — одним агрегатом, без N+1.
     */
    public function scopeWithTakenSeats(Builder $query): Builder
    {
        return $query->withSum(
            ['registrations as taken_seats' => fn (Builder $q): Builder => $q->confirmed()],
            'team_size',
        );
    }

    /**
     * Фильтр «только со свободными местами» (п. 7.3).
     * Подзапрос вместо HAVING по агрегату: HAVING с негруппируемым полем
     * max_participants отклоняется строгим SQL-режимом (MySQL 8 / MariaDB).
     */
    public function scopeWithFreePlaces(Builder $query): Builder
    {
        return $query->whereRaw(
            'max_participants > COALESCE((SELECT SUM(r.team_size) FROM event_registrations r'.
            ' WHERE r.event_id = events.id AND r.status = ?), 0)',
            [RegistrationStatus::Confirmed->value],
        );
    }

    // --- Подсчёт мест (п. 8.2) ---

    /** Занятые места для одного мероприятия (вне списков). */
    public function takenSeats(): int
    {
        return (int) $this->registrations()
            ->confirmed()
            ->sum('team_size');
    }

    /** Свободные места = max(0, лимит − занятые) (п. 8.2). */
    public function freeSeats(?int $takenSeats = null): int
    {
        $taken = $takenSeats ?? $this->takenSeats();

        return max(0, $this->max_participants - $taken);
    }

    /**
     * Изображение карточки: загруженное превью либо заглушка
     * направления (п. 7.2) с общим запасным вариантом.
     */
    public function imageUrl(): string
    {
        if ($this->image_preview_path !== null) {
            return Storage::disk('public')->url($this->image_preview_path);
        }

        $placeholder = $this->direction?->placeholder_path;

        return $placeholder !== null && $placeholder !== ''
            ? asset($placeholder)
            : asset('images/directions/default.svg');
    }

    /** Полный размер (1200×675) для страницы мероприятия. */
    public function fullImageUrl(): ?string
    {
        return $this->image_full_path !== null
            ? Storage::disk('public')->url($this->image_full_path)
            : null;
    }

    /**
     * Занятые места по ЛЮДЯМ — участникам снимков подтверждённых
     * регистраций (п. 8.2). Авторитетный подсчёт для транзакций
     * регистрации; для списков используется агрегат withTakenSeats().
     */
    public function occupiedSeatsByPeople(): int
    {
        return RegistrationParticipant::query()
            ->whereIn('registration_id', $this->registrations()->confirmed()->select('id'))
            ->count();
    }
}
