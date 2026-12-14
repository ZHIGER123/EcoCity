<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RegistrationParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_id',
        'user_id',
        'joined_team_at',
    ];

    protected function casts(): array
    {
        return [
            'joined_team_at' => 'datetime',
        ];
    }

    // --- Связи ---

    public function registration(): BelongsTo
    {
        return $this->belongsTo(EventRegistration::class, 'registration_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Отметка присутствия (п. 8.6) — одна на участника снимка. */
    public function attendanceMark(): HasOne
    {
        return $this->hasOne(AttendanceMark::class, 'registration_participant_id');
    }
}
