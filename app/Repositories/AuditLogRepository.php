<?php

namespace App\Repositories;

use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class AuditLogRepository
{
    public function create(array $data): AuditLog
    {
        return AuditLog::create($data);
    }

    public function paginateFiltered(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        return AuditLog::query()
            ->with('actor')
            ->when(!empty($filters['module']), fn(Builder $q) => $q->where('module', $filters['module']))
            ->when(!empty($filters['actor_id']), fn(Builder $q) => $q->where('actor_id', (int)$filters['actor_id']))
            ->when(!empty($filters['action']), fn(Builder $q) => $q->where('action', 'like', "%{$filters['action']}%"))
            ->when(!empty($filters['date_from']), fn(Builder $q) => $q->whereDate('created_at', '>=', $filters['date_from']))
            ->when(!empty($filters['date_to']), fn(Builder $q) => $q->whereDate('created_at', '<=', $filters['date_to']))
            ->when(!empty($filters['search']), function (Builder $q) use ($filters) {
                $term = trim($filters['search']);
                $q->where(function (Builder $sub) use ($term) {
                    $sub->where('description', 'like', "%{$term}%")
                        ->orWhere('actor_name', 'like', "%{$term}%")
                        ->orWhere('action', 'like', "%{$term}%");
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage);
    }

    public function getDistinctModules(): array
    {
        return AuditLog::query()
            ->select('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->all();
    }

    public function findById(int $id): ?AuditLog
    {
        return AuditLog::with('actor')->find($id);
    }
}
