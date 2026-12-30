<?php

namespace App\Repositories;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\FeeSchedule;
use App\Models\Level;
use App\Models\Programme;
use App\Models\ProgrammeCourseAdviser;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminRepository
{
    /* -------------------- SESSIONS -------------------- */
    public function getCurrentSessionId(): ?int
    {
        return AcademicSession::where('is_current', true)->value('id');
    }

    public function getAllSessions(): Collection
    {
        return AcademicSession::with([
            'cohorts' => fn($query) => $query
                ->withCount(['applications', 'studentRecords'])
                ->orderBy('id'),
        ])->orderByDesc('id')->get();
    }

    public function findCohortOrFail(int $id): Cohort
    {
        return Cohort::findOrFail($id);
    }

    public function upsertCohort(?int $id, array $attributes): Cohort
    {
        return Cohort::updateOrCreate(['id' => $id], $attributes);
    }

    public function toggleCohortActive(Cohort $cohort): Cohort
    {
        $cohort->update(['is_active' => !$cohort->is_active]);

        return $cohort->fresh();
    }

    public function clearCurrentSessionFlag(): void
    {
        AcademicSession::query()->update(['is_current' => false]);
    }

    public function findSessionOrFail(int $id): AcademicSession
    {
        return AcademicSession::findOrFail($id);
    }

    public function upsertSession(?int $id, array $attributes): AcademicSession
    {
        return AcademicSession::updateOrCreate(['id' => $id], $attributes);
    }

    /* -------------------- FACULTIES, DEPTS & PROGRAMMES -------------------- */
    public function getAllFaculties(): Collection
    {
        return Faculty::orderBy('name')->get();
    }

    public function getAllDepartments(): Collection
    {
        return Department::with('faculty')->orderBy('name')->get();
    }

    public function getAllProgrammes(): Collection
    {
        return Programme::with('department.faculty')->orderBy('name')->get();
    }

    public function upsertFaculty(?int $id, array $attributes): Faculty
    {
        return Faculty::updateOrCreate(['id' => $id], $attributes);
    }

    public function upsertDepartment(?int $id, array $attributes): Department
    {
        return Department::updateOrCreate(['id' => $id], $attributes);
    }

    public function upsertProgramme(?int $id, array $attributes): Programme
    {
        return Programme::updateOrCreate(['id' => $id], $attributes);
    }

    /* -------------------- FEE SCHEDULES -------------------- */
    public function getAllFeeSchedules(): Collection
    {
        return FeeSchedule::with(['session', 'programme'])
            ->orderByDesc('academic_session_id')
            ->get();
    }

    public function findFeeScheduleOrFail(int $id): FeeSchedule
    {
        return FeeSchedule::findOrFail($id);
    }

    public function upsertFeeSchedule(?int $id, array $attributes): FeeSchedule
    {
        return FeeSchedule::updateOrCreate(['id' => $id], $attributes);
    }

    /* -------------------- COURSE ADVISERS -------------------- */
    public function getCourseAdviserAssignments(): Collection
    {
        return DB::table('programme_course_advisers as pca')
            ->join('users', 'users.id', '=', 'pca.user_id')
            ->join('programmes', 'programmes.id', '=', 'pca.programme_id')
            ->leftJoin('academic_sessions', 'academic_sessions.id', '=', 'pca.academic_session_id')
            ->select(
                'pca.*',
                'users.name as adviser_name',
                'users.email as adviser_email',
                'programmes.name as programme_name',
                'academic_sessions.name as session_name'
            )
            ->orderBy('programmes.name')
            ->orderBy('pca.level')
            ->get();
    }

    public function upsertCourseAdviser(
        int   $userId,
        int   $programmeId,
        array $levels,
        ?int  $sessionId,
        array $whatsappNumbers = []
    ): void
    {
        DB::transaction(function () use ($userId, $programmeId, $levels, $sessionId, $whatsappNumbers) {
            foreach (array_unique($levels) as $level) {
                ProgrammeCourseAdviser::updateOrCreate(
                    [
                        'programme_id' => $programmeId,
                        'level' => (int)$level,
                        'academic_session_id' => $sessionId,
                    ],
                    [
                        'user_id' => $userId,
                        'whatsapp_numbers' => $whatsappNumbers,
                    ]
                );
            }
        });
    }

    public function deleteCourseAdviser(int $assignmentId): bool
    {
        return DB::table('programme_course_advisers')
                ->where('id', $assignmentId)
                ->delete() > 0;
    }

    /* -------------------- USERS, STAFF & RBAC -------------------- */
    public function findUserOrFail(int $userId): User
    {
        return User::findOrFail($userId);
    }

    public function findUserWithFullProfile(int $userId): User
    {
        return User::with([
            'applications' => fn($q) => $q->latest('id'),
            'applications.session',
            'applications.cohort',
            'applications.approvedProgramme.department.faculty',
            'applications.firstChoiceProgramme.department.faculty',
            'applications.secondChoiceProgramme.department.faculty',
            'applications.documents',
            'applications.payments' => fn($q) => $q->where('status', \App\Enums\PaymentStatus::SUCCESS)->latest('id'),
            'studentRecord.programme.department.faculty',
            'studentRecord.entrySession',
            'studentRecord.cohort',
            'studentRecord.courseRegistrations.course',
            'studentRecord.courseRegistrations.academicSession',
        ])->findOrFail($userId);
    }

    public function getAllCohortsWithSession(): Collection
    {
        return Cohort::with('session')
            ->orderByDesc('academic_session_id')
            ->orderBy('id')
            ->get();
    }

    public function paginateApplicantsAndStudents(string $search = '', string $roleFilter = '', int $perPage, ?int $cohortId = null): LengthAwarePaginator
    {
        return User::with(['applications', 'studentRecord'])
            ->whereIn('role', [UserRole::APPLICANT, UserRole::STUDENT])
            ->when($roleFilter, fn($q) => $q->where('role', $roleFilter))
            ->when($cohortId, function ($q) use ($cohortId) {
                $q->where(function ($sub) use ($cohortId) {
                    $sub->whereHas('applications', fn($a) => $a->where('cohort_id', $cohortId))
                        ->orWhereHas('studentRecord', fn($s) => $s->where('cohort_id', $cohortId));
                });
            })
            ->when($search, function ($q) use ($search) {
                $term = '%' . trim($search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhereHas('applications', fn($aq) => $aq->where('application_number', 'like', $term))
                        ->orWhereHas('studentRecord', fn($sq) => $sq->where('matric_number', 'like', $term));
                });
            })
            ->latest()
            ->paginate($perPage);
    }

    public function getStaffUsers(): Collection
    {
        $staffRoles = array_map(
            fn(UserRole $role) => $role->value,
            array_filter(UserRole::cases(), fn(UserRole $role) => $role->isStaff())
        );

        return User::whereIn('role', $staffRoles)
            ->orderBy('name')
            ->get();
    }

    public function getUsersByRole(UserRole ...$roles): Collection
    {
        $roleValues = array_map(fn(UserRole $role) => $role->value, $roles);

        return User::whereIn('role', $roleValues)
            ->orderBy('name')
            ->get();
    }

    public function upsertUser(?int $id, array $attributes): User
    {
        return User::updateOrCreate(['id' => $id], $attributes);
    }

    public function getPermissionsGroupedByModule(): Collection
    {
        return DB::table('permissions')
            ->orderBy('module')
            ->get()
            ->groupBy('module');
    }

    public function getPermissionIdsForRole(string $roleValue): array
    {
        return DB::table('role_permissions')
            ->where('role', $roleValue)
            ->pluck('permission_id')
            ->map(fn($id) => (string)$id)
            ->toArray();
    }

    public function replaceRolePermissions(string $roleValue, array $permissionIds): void
    {
        DB::table('role_permissions')->where('role', $roleValue)->delete();

        $rows = array_map(fn($pid) => [
            'role' => $roleValue,
            'permission_id' => (int)$pid,
            'created_at' => now(),
            'updated_at' => now(),
        ], $permissionIds);

        if (!empty($rows)) {
            DB::table('role_permissions')->insert($rows);
        }
    }


    /* -------------------- COURSES -------------------- */
    public function findCourseOrFail(int $id): Course
    {
        return Course::findOrFail($id);
    }

    public function paginateCourses(?int $programmeId = null, int $perPage = 20): LengthAwarePaginator
    {
        return Course::with('programme')
            ->when($programmeId, fn($q) => $q->where('programme_id', $programmeId))
            ->orderBy('level')
            ->orderBy('semester')
            ->orderBy('code')
            ->paginate($perPage);
    }

    public function upsertCourse(?int $id, array $attributes): Course
    {
        return Course::updateOrCreate(['id' => $id], $attributes);
    }

    /* -------------------- PIPELINE COUNTS -------------------- */
    public function getAdmissionsPipelineCounts(): array
    {
        $counts = Application::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'submitted' => (int)($counts[ApplicationStatus::SUBMITTED->value] ?? 0),
            'verified' => (int)($counts[ApplicationStatus::VERIFIED->value] ?? 0),
            'offered' => (int)($counts[ApplicationStatus::OFFERED->value] ?? 0),
            'accepted' => (int)($counts[ApplicationStatus::ACCEPTED->value] ?? 0),
            'cleared' => (int)($counts[ApplicationStatus::CLEARED->value] ?? 0),
            'enrolled' => StudentRecord::count(),
        ];
    }

    /* -------------------- FACULTIES, DEPTS & PROGRAMMES -------------------- */
    public function findProgrammeOrFail(int $id): Programme
    {
        return Programme::findOrFail($id);
    }

    public function getBiodataLookupOptions(?int $stateId = null): array
    {
        return [
            'programmes' => Programme::orderBy('name')->get(['id', 'name', 'code']),
            'countries' => DB::table('countries')->orderBy('name')->get(['id', 'name']),
            'states' => DB::table('states')->orderBy('name')->get(['id', 'name']),
            'lgas' => $stateId
                ? DB::table('lgas')->where('state_id', $stateId)->orderBy('name')->get(['id', 'name'])
                : collect(),
            'cohorts' => $this->getAllCohortsWithSession(),
        ];
    }

    public function updateUserIdentity(User $user, array $attributes): User
    {
        $user->update(\Illuminate\Support\Arr::only($attributes, [
            'name',
            'email',
            'phone',
        ]));

        return $user->fresh();
    }

    public function updateApplicationBiodata(Application $application, array $attributes): Application
    {
        $application->update(\Illuminate\Support\Arr::only($attributes, [
            'first_choice_programme_id',
            'second_choice_programme_id',
            'approved_programme_id',
            'first_name',
            'middle_name',
            'last_name',
            'date_of_birth',
            'gender',
            'nin',
            'cohort_id',
            'state_id',
            'lga_id',
            'residential_address',
            'next_of_kin_name',
            'next_of_kin_phone',
            'next_of_kin_relationship',
            'next_of_kin_address',
            'entry_mode',
            'whatsapp_number',
            'country_id',
            'nationality',
        ]));

        return $application->fresh();
    }

    /* -------------------- ADMISSION SUBJECTS -------------------- */
    public function paginateSubjects(string $search = '', int $perPage = 25): LengthAwarePaginator
    {
        return Subject::query()
            ->when($search, function ($q) use ($search) {
                $term = '%' . trim($search) . '%';
                $q->where(fn($sub) => $sub->where('name', 'like', $term)->orWhere('code', 'like', $term));
            })
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function findSubjectOrFail(int $id): Subject
    {
        return Subject::findOrFail($id);
    }

    public function createOrUpdateSubject(?int $id, array $data): Subject
    {
        return Subject::updateOrCreate(
            ['id' => $id],
            [
                'name' => trim($data['name']),
                'code' => strtoupper(trim($data['code'])),
                'is_active' => (bool)($data['is_active'] ?? true),
            ]
        );
    }

    public function toggleSubjectActive(Subject $subject): Subject
    {
        $subject->update(['is_active' => !$subject->is_active]);

        return $subject->fresh();
    }

    public function deleteSubject(Subject $subject): void
    {
        $subject->delete();
    }

    public function getActiveLevels(): Collection
    {
        return DB::table('levels')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
    }

    public function getFirstProgrammeCode(): ?string
    {
        return Programme::orderBy('id')->value('code');
    }

    public function getProgrammeCodeToIdMap(): array
    {
        return Programme::pluck('id', 'code')
            ->mapWithKeys(fn($id, $code) => [strtoupper(trim((string)$code)) => (int)$id])
            ->all();
    }

    public function bulkUpsertCourses(array $records): int
    {
        if (empty($records)) {
            return 0;
        }

        return DB::transaction(function () use ($records) {
            $count = 0;

            foreach ($records as $record) {
                Course::updateOrCreate(
                    [
                        'programme_id' => $record['programme_id'],
                        'code' => $record['code'],
                    ],
                    [
                        'title' => $record['title'],
                        'credit_units' => $record['credit_units'],
                        'level' => $record['level'],
                        'semester' => $record['semester'],
                        'is_elective' => $record['is_elective'],
                        'is_active' => $record['is_active'],
                    ]
                );

                $count++;
            }

            return $count;
        });
    }

    public function getActiveLevelCodes(): array
    {
        return Level::where('is_active', true)
            ->orderBy('code')
            ->pluck('code')
            ->map(fn($code) => (int)$code)
            ->all();
    }
}
