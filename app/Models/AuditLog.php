<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    // Таблица в схеме — единственное число (audit_log).
    protected $table = 'audit_log';

    protected $fillable = [
        'actor_id',
        'actor_name',
        'action',
        'object_type',
        'object_id',
        'old_values',
        'new_values',
        'ip',
    ];

    /** Автор записи; у системных записей actor_id = null. */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }
}
