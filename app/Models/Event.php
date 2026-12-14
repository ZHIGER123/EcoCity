<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
