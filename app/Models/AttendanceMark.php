<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceMark extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_participant_id',
        'present',
        'marked_by',
    ];

    protected function casts(): array
    {
        return [
            'present' => 'boolean',
        ];
    }

    // --- Связи ---

    public function participant(): BelongsTo
    {
        return $this->belongsTo(RegistrationParticipant::class, 'registration_participant_id');
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
