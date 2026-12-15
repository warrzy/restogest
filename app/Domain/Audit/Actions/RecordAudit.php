<?php

declare(strict_types=1);

namespace App\Domain\Audit\Actions;

use App\Domain\Audit\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class RecordAudit
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function handle(
        string $action,
        ?User $actor = null,
        ?int $organizationId = null,
        ?Model $subject = null,
        array $context = [],
        ?int $establishmentId = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'organization_id' => $organizationId,
            'establishment_id' => $establishmentId,
            'user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject !== null ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'context' => $context,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
