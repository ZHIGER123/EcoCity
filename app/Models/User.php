<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Role, is_blocked и must_change_password никогда не приходят из запроса (п. 3.5):
     * меняются только сервисами и сидерами.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_blocked' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    // --- Связи ---

    /** Полная история членства во всех командах (записи не удаляются, п. 6.5). */
    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    /** Активное членство (left_at IS NULL) — не более одного (уникальный индекс БД). */
    public function activeMembership(): HasMany
    {
        return $this->memberships()->whereNull('left_at');
    }

    /** Команда, в которой пользователь состоит сейчас (или null). */
    public function team(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_memberships')
            ->wherePivotNull('left_at')
            ->withPivot('joined_at');
    }

    /** Текущая команда как модель (не более одной — уникальный индекс активного членства). */
    public function activeTeam(): HasOneThrough
    {
        return $this->hasOneThrough(
            Team::class,
            TeamMembership::class,
            'user_id',
            'id',
            'id',
            'team_id',
        )->whereNull('team_memberships.left_at');
    }

    /** Команды, капитаном которых пользователь является. */
    public function captainedTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'captain_id');
    }

    /** Заявки на вступление в команды. */
    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    /** Заявка волонтёра этого пользователя (связь по email, п. 5.3). */
    public function volunteerApplication(): HasOne
    {
        return $this->hasOne(VolunteerApplication::class, 'email', 'email');
    }

    /** Отметки присутствия, выставленные этим администратором (п. 8.6). */
    public function attendanceMarks(): HasMany
    {
        return $this->hasMany(AttendanceMark::class, 'marked_by');
    }
}
