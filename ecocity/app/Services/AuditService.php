<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
        'token_hash',
        'temp_password',
    ];

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $action,
        ?User $actor = null,
        Model|string|null $subject = null,
        ?int $subjectId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        bool $isSystem = false,
        ?string $ipAddress = null,
    ): AuditLog {
        $resolvedType = null;
        $resolvedId = $subjectId;

        if ($subject instanceof Model) {
            $resolvedType = class_basename($subject);
            $resolvedId = (int) $subject->getKey();
        } elseif (is_string($subject)) {
            $resolvedType = $subject;
        }

        $ip = $ipAddress;
        if ($ip === null && app()->bound('request')) {
            $ip = request()->ip();
        }

        return AuditLog::query()->create([
            'user_id' => $isSystem ? null : $actor?->id,
            'is_system' => $isSystem,
            'action' => $action,
            'subject_type' => $resolvedType,
            'subject_id' => $resolvedId,
            'old_values' => $oldValues !== null ? $this->sanitize($oldValues) : null,
            'new_values' => $newValues !== null ? $this->sanitize($newValues) : null,
            'ip_address' => $ip,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitize(array $values): array
    {
        $clean = [];
        foreach ($values as $key => $value) {
            $lower = strtolower((string) $key);
            if ($this->isSensitiveKey($lower)) {
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitize($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    private function isSensitiveKey(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($key === $sensitive || str_contains($key, 'password') || str_contains($key, 'token') || str_contains($key, 'hash')) {
                return true;
            }
        }

        return false;
    }
}
