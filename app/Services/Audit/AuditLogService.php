<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use App\Repositories\AuditLogRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    protected static bool $suppressModelEvents = false;

    public function __construct(
        protected AuditLogRepository $repository
    )
    {
    }

    public function record(
        string $module,
        string $action,
        string $description,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User  $actor = null
    ): AuditLog
    {
        $user = $actor ?? Auth::user();

        $roleLabel = null;
        if ($user?->role) {
            $roleLabel = is_object($user->role) && method_exists($user->role, 'label')
                ? $user->role->label()
                : (string)($user->role->value ?? $user->role);
        }

        return $this->repository->create([
            'module' => strtolower($module),
            'action' => strtolower($action),
            'description' => $description,
            'actor_id' => $user?->id,
            'actor_name' => $user?->name ?? 'System',
            'actor_role' => $roleLabel,
            'auditable_type' => $auditable ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => !empty($oldValues) ? $oldValues : null,
            'new_values' => !empty($newValues) ? $newValues : null,
            'ip_address' => app()->runningInConsole() ? '127.0.0.1' : request()->ip(),
            'user_agent' => app()->runningInConsole() ? 'Console' : request()->userAgent(),
            'created_at' => now(),
        ]);
    }

    public function withoutModelAuditing(callable $callback): mixed
    {
        self::$suppressModelEvents = true;

        try {
            return $callback();
        } finally {
            self::$suppressModelEvents = false;
        }
    }

    public static function isModelAuditingSuppressed(): bool
    {
        return self::$suppressModelEvents;
    }

    public function getPaginatedLogs(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        return $this->repository->paginateFiltered($filters, $perPage);
    }

    public function getModules(): array
    {
        return $this->repository->getDistinctModules();
    }

    public function getLogDetails(int $id): ?AuditLog
    {
        return $this->repository->findById($id);
    }
}
