<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
        'token_hash',
    ];

    public function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null,
        bool $isSystem = false,
        ?string $ipAddress = null
    ): AuditLog {
        $resolvedActor = $isSystem ? null : ($actor ?? Auth::user());

        $actorLabel = $isSystem
            ? 'Система'
            : ($resolvedActor ? "{$resolvedActor->name} ({$resolvedActor->email})" : 'Гость');

        return AuditLog::create([
            'user_id' => $resolvedActor?->id,
            'actor_label' => $actorLabel,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $this->sanitize($oldValues),
            'new_values' => $this->sanitize($newValues),
            'ip_address' => $ipAddress ?? Request::ip(),
            'created_at' => now(),
        ]);
    }

    private function sanitize(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $filtered = [];
        foreach ($values as $key => $value) {
            if (in_array((string) $key, self::SENSITIVE_KEYS, true)) {
                continue;
            }
            $filtered[$key] = $value;
        }

        return $filtered === [] ? null : $filtered;
    }
}
