<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    /**
     * Record an audit log entry for a sensitive domain action.
     *
     * @param  User|int|null  $actor
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        User|int|null $actor,
        string $action,
        Model $entity,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $ip = null
    ): AuditLog {
        $userId = $actor instanceof User ? $actor->id : $actor;

        return AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => class_basename($entity),
            'entity_id' => $entity->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ip ?? (app()->runningInConsole() ? '127.0.0.1' : request()->ip()),
        ]);
    }
}
