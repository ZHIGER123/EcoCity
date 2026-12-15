<?php

namespace App\Models;

use App\Enums\EventStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventStatusHistory extends Model
{
    public const UPDATED_AT = null;

    // Таблица в схеме — единственное число (event_status_history).
    protected $table = 'event_status_history';

    protected $fillable = [
        'event_id',
        'from_status',
        'to_status',
        'changed_by',
        'is_system',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => EventStatus::class,
            'to_status' => EventStatus::class,
            'is_system' => 'boolean',
        ];
    }

    // --- Связи ---

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** NULL вместе с is_system — переход выполнен планировщиком («Система», п. 7.5). */
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
