<?php

namespace App\Repositories;

use App\Enums\DocumentType;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationAssignmentLog;
use App\Models\ApplicationDocument;
use App\Enums\ApplicationStatus;
use App\Models\Programme;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ApplicationRepository
{
    public function create(array $data): Application
    {
        return Application::create($data);
    }

    public function update(Application $application, array $data): bool
    {
        return $application->update($data);
    }

    public function findActiveByUserId(int $userId): ?Application
    {
        return Application::with([
            'firstChoiceProgramme',
            'secondChoiceProgramme',
            'approvedProgramme',
            'documents',
            'clearance',
            'studentRecord',
        ])
            ->where('user_id', $userId)
            ->latest()
            ->first();
    }

    public function upsertDocument(int $applicationId, DocumentType $type, array $attributes): ApplicationDocument
    {
        return ApplicationDocument::updateOrCreate(
            [
                'application_id' => $applicationId,
                'document_type' => $type,
            ],
            $attributes
        );
    }

    /**
     * Restricts applications to only the (programme_id, level) combinations assigned
     * to a Registry user. Super Admin and Admin bypass this restriction.
     */
    protected function applyStaffScope(Builder $query, ?Collection $assignments): Builder
    {
        if ($assignments === null) {
            return $query;
        }

        if ($assignments->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $outer) use ($assignments) {
            foreach ($assignments as $row) {
                $outer->orWhere(function (Builder $pair) use ($row) {
                    $pair->where(function (Builder $prog) use ($row) {
                        $prog->where('first_choice_programme_id', $row->programme_id)
                            ->orWhere('second_choice_programme_id', $row->programme_id)
                            ->orWhere('approved_programme_id', $row->programme_id);
                    })
                        ->where(function (Builder $lvl) use ($row) {
                            $lvl->whereHas('studentRecord', function (Builder $sr) use ($row) {
                                $sr->where('current_level', $row->level);
                            });

                            if ((int)$row->level === 100) {
                                $lvl->orWhereDoesntHave('studentRecord');
                            }
                        })
                        ->when($row->academic_session_id, function (Builder $sess) use ($row) {
                            $sess->where('academic_session_id', $row->academic_session_id);
                        });
                });
            }
        });
    }

    public function paginateForStaff(
        ?ApplicationStatus $status = null,
        ?string            $search = null,
        ?int               $programmeId = null,
        ?Collection        $adviserAssignments = null,
        int                $perPage = 15
    ): LengthAwarePaginator
    {
        $query = Application::with([
            'user',
            'session',
            'firstChoiceProgramme.department.faculty',
            'secondChoiceProgramme.department.faculty',
            'approvedProgramme',
            'documents',
            'payments',
        ]);

        $this->applyStaffScope($query, $adviserAssignments);

        return $query
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($programmeId, function ($q) use ($programmeId) {
                $q->where(function ($sub) use ($programmeId) {
                    $sub->where('first_choice_programme_id', $programmeId)
                        ->orWhere('second_choice_programme_id', $programmeId)
                        ->orWhere('approved_programme_id', $programmeId);
                });
            })
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('application_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('nin', 'like', "%{$search}%")
                        ->orWhereHas('user', fn($u) => $u->where('email', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw('COALESCE(submitted_at, updated_at) DESC')
            ->paginate($perPage);
    }

    public function findWithFullDetails(int $applicationId): Application
    {
        return Application::with([
            'user',
            'session',
            'country',
            'state',
            'lgaRecord',
            'cohort',
            'assignedAdviser',
            'firstChoiceProgramme.department.faculty',
            'secondChoiceProgramme.department.faculty',
            'approvedProgramme.department.faculty',
            'documents',
            'payments',
            'clearance',
            'assignmentLogs.fromAdviser',
            'assignmentLogs.toAdviser',
            'assignmentLogs.assignedBy',
        ])->findOrFail($applicationId);
    }

    public function getStatusCounts(?Collection $adviserAssignments = null): array
    {
        $query = Application::query();
        $this->applyStaffScope($query, $adviserAssignments);

        return $query->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
    }

    public function getAdviserAssignmentsForStaff(User $staff): ?Collection
    {
        if ($staff->role !== UserRole::REGISTRY) {
            return null;
        }

        return DB::table('programme_course_advisers')
            ->where('user_id', $staff->id)
            ->select(['programme_id', 'level', 'academic_session_id'])
            ->get();
    }

    public function getAssignedProgrammes(?Collection $adviserAssignments): ?Collection
    {
        if ($adviserAssignments === null) {
            return null;
        }

        $programmeIds = $adviserAssignments->pluck('programme_id')->unique()->values();

        return Programme::whereIn('id', $programmeIds)
            ->orderBy('name')
            ->get();
    }

    /**
     * Pool buckets:
     * - 'pool'        => unassigned applications (assigned_adviser_id IS NULL)
     * - 'mine'        => applications locked to $staff->id
     * - 'all_assigned'=> all locked applications (SUPER_ADMIN only)
     */
    protected function applyPoolBucket(Builder $query, User $staff, string $bucket): Builder
    {
        if ($bucket === 'mine') {
            return $query->where('assigned_adviser_id', $staff->id);
        }

        if ($bucket === 'all_assigned' && $staff->role === UserRole::SUPER_ADMIN) {
            return $query->whereNotNull('assigned_adviser_id');
        }

        // Default to 'pool' (unassigned) so REGISTRY never sees another officer's locked files
        return $query->whereNull('assigned_adviser_id');
    }

    public function paginateForPoolWorkbench(
        User               $staff,
        string             $bucket = 'pool',
        ?ApplicationStatus $status = null,
        ?string            $search = null,
        ?int               $programmeId = null,
        int                $perPage = 15
    ): LengthAwarePaginator
    {
        $query = Application::with([
            'user',
            'session',
            'cohort',
            'assignedAdviser',
            'firstChoiceProgramme.department.faculty',
            'secondChoiceProgramme.department.faculty',
            'approvedProgramme',
            'documents',
            'payments',
        ]);

        $this->applyPoolBucket($query, $staff, $bucket);

        return $query
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($programmeId, function ($q) use ($programmeId) {
                $q->where(function ($sub) use ($programmeId) {
                    $sub->where('first_choice_programme_id', $programmeId)
                        ->orWhere('second_choice_programme_id', $programmeId)
                        ->orWhere('approved_programme_id', $programmeId);
                });
            })
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('application_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('nin', 'like', "%{$search}%")
                        ->orWhereHas('user', fn($u) => $u->where('email', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw('COALESCE(submitted_at, updated_at) DESC')
            ->paginate($perPage);
    }

    public function getPoolBucketCounts(User $staff): array
    {
        $counts = [
            'pool' => Application::whereNull('assigned_adviser_id')->count(),
            'mine' => Application::where('assigned_adviser_id', $staff->id)->count(),
        ];

        if ($staff->role === UserRole::SUPER_ADMIN) {
            $counts['all_assigned'] = Application::whereNotNull('assigned_adviser_id')->count();
        }

        return $counts;
    }

    public function getStatusCountsForBucket(User $staff, string $bucket = 'pool'): array
    {
        $query = Application::query();
        $this->applyPoolBucket($query, $staff, $bucket);

        return $query->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
    }

    public function atomicClaim(int $applicationId, int $adviserId): bool
    {
        return Application::where('id', $applicationId)
                ->whereNull('assigned_adviser_id')
                ->update([
                    'assigned_adviser_id' => $adviserId,
                    'assigned_at' => now(),
                ]) === 1;
    }

    public function logAssignment(
        int     $applicationId,
        ?int    $fromAdviserId,
        int     $toAdviserId,
        int     $assignedById,
        string  $action,
        ?string $reason = null
    ): void
    {
        ApplicationAssignmentLog::create([
            'application_id' => $applicationId,
            'from_adviser_id' => $fromAdviserId,
            'to_adviser_id' => $toAdviserId,
            'assigned_by_id' => $assignedById,
            'action' => $action,
            'reason' => $reason,
        ]);
    }

    public function getAssignableReviewers(): Collection
    {
        return User::whereIn('role', [UserRole::REGISTRY, UserRole::SUPER_ADMIN])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);
    }
}
