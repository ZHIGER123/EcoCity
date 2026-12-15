<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Request;

/**
 * Журнал аудита (п. 9.3): запись создаётся внутри той же транзакции,
 * что и изменение. Пароли, токены и хеши в журнал не попадают —
 * вызывающий код обязан передавать уже очищенные значения.
 */
class AuditLogger
{
    public function log(
        ?User $actor,
        string $action,
        string $objectType,
        ?int $objectId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): void {
        AuditLog::create([
            'actor_id' => $actor?->id,
            // Планировщик и системные переходы пишутся как «Система» (п. 7.5).
            'actor_name' => $actor?->name ?? __('messages.audit_system'),
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip' => Request::ip(),
        ]);
    }
}
