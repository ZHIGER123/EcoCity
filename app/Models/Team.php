<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'captain_id',
    ];

    protected function casts(): array
    {
        return [
            'is_dissolved' => 'boolean',
        ];
    }

    // --- Связи ---

    public function captain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captain_id');
    }

    /** Полная история членства (записи не удаляются, п. 6.5). */
    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    /** Текущий состав (left_at IS NULL). */
    public function activeMemberships(): HasMany
    {
        return $this->memberships()->whereNull('left_at');
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(TeamInvite::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    // --- Scopes ---

    /** Расформированные команды скрыты; админ включает их фильтром (п. 6.1). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_dissolved', false);
    }

    /** Поиск по названию без учёта регистра (п. 6.1). */
    public function scopeSearchByName(Builder $query, string $term): Builder
    {
        return $query->where('name', 'like', '%'.mb_strtolower($term).'%');
    }

    /** Свободные места = max_team_size − текущий состав (п. 6.1). */
    public function scopeWithFreePlaces(Builder $query, int $maxTeamSize): Builder
    {
        return $query->withCount(['activeMemberships as active_members_count'])
            ->havingRaw('active_members_count < ?', [$maxTeamSize]);
    }
}
