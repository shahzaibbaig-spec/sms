<?php

namespace App\Services\Sis;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogService
{
    public function log(
        string $entityType,
        int $entityId,
        string $action,
        ?array $oldValues,
        ?array $newValues,
        ?User $performedBy = null,
        ?Request $request = null
    ): AuditLog {
        return AuditLog::create([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'performed_by' => $performedBy?->id,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    public function logModel(
        Model $model,
        string $action,
        ?array $oldValues,
        ?array $newValues,
        ?User $performedBy = null,
        ?Request $request = null
    ): AuditLog {
        return $this->log(
            entityType: $model::class,
            entityId: (int) $model->getKey(),
            action: $action,
            oldValues: $oldValues,
            newValues: $newValues,
            performedBy: $performedBy,
            request: $request
        );
    }
}
