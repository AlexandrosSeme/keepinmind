<?php

declare(strict_types=1);

namespace App\Core\Audit\Services;

use App\Core\Audit\Models\AuditLog;
use Illuminate\Http\Request;

/** Records staff actions with actor, subject and request context. */
final class AuditTrail
{
    /**
     * @param  array<string, mixed>|null  $details
     */
    public function record(
        string $action,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?array $details = null,
        ?Request $request = null,
    ): AuditLog {
        $request ??= request();

        return AuditLog::query()->create([
            'actor_user_id' => $request?->user()?->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'details' => $details,
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 512) : null,
        ]);
    }
}
