<?php

namespace App\Services\Admin;

use App\Enums\DocumentType;
use App\Enums\PaymentPlan;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\AcademicSession;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\FeeSchedule;
use App\Models\Programme;
use App\Models\Subject;
use App\Models\User;
use App\Repositories\AdminRepository;
use App\Services\Admissions\ApplicationWizardService;
use App\Services\Bursary\BursaryReportService;
use App\Services\Notifications\PortalNotificationService;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class AdminManagementService
{
    public function __construct(
        protected AdminRepository           $adminRepo,
        protected BursaryReportService      $bursaryService,
        protected PortalNotificationService $notifications,
    )
    {
    }

    public const int MIN_CREDIT_UNITS = 1;

    public const int MAX_CREDIT_UNITS = 12;

    /* -------------------- DASHBOARD -------------------- */
    public function getCommandDashboardData(): array
    {
        return array_merge(
            $this->bursaryService->getDashboardMetrics(),
            ['pipeline' => $this->adminRepo->getAdmissionsPipelineCounts()]
        );
    }

    /* -------------------- ACADEMIC SESSIONS -------------------- */
    public function getDefaultActiveSessionId(): ?int
    {
        return $this->adminRepo->getCurrentSessionId();
    }

    public function getSessionsScreenData(): array
    {
        return [
            'sessions' => $this->adminRepo->getAllSessions(),
        ];
    }

    public function saveSession(?int $id, array $data): AcademicSession
    {
        return DB::transaction(function () use ($id, $data) {
            if (!empty($data['is_active'])) {
                $this->adminRepo->clearCurrentSessionFlag();
            }

            return $this->adminRepo->upsertSession($id, [
                'name' => trim($data['name']),
                'short_year' => trim($data['short_year']),
                'is_current' => (bool)($data['is_active'] ?? false),
                'admissions_open' => (bool)($data['admissions_open'] ?? false),
            ]);
        });
    }

    public function getCohortForEdit(int $cohortId): array
    {
        $cohort = $this->adminRepo->findCohortOrFail($cohortId);

        return [
            'id' => $cohort->id,
            'academic_session_id' => $cohort->academic_session_id,
            'name' => $cohort->name,
            'code' => $cohort->code,
            'application_opens_at' => $cohort->application_opens_at?->format('Y-m-d'),
            'application_closes_at' => $cohort->application_closes_at?->format('Y-m-d'),
            'starts_at' => $cohort->starts_at?->format('Y-m-d'),
            'ends_at' => $cohort->ends_at?->format('Y-m-d'),
            'is_active' => (bool)$cohort->is_active,
        ];
    }

    public function saveCohort(?int $cohortId, array $data): Cohort
    {
        return $this->adminRepo->upsertCohort($cohortId, [
            'academic_session_id' => $data['academic_session_id'],
            'name' => trim($data['name']),
            'code' => strtoupper(trim($data['code'])),
            'application_opens_at' => $data['application_opens_at'] ?: null,
            'application_closes_at' => $data['application_closes_at'] ?: null,
            'starts_at' => $data['starts_at'] ?: null,
            'ends_at' => $data['ends_at'] ?: null,
            'is_active' => (bool)($data['is_active'] ?? true),
        ]);
    }

    public function toggleCohortStatus(int $cohortId): \App\Models\Cohort
    {
        $cohort = $this->adminRepo->findCohortOrFail($cohortId);

        return $this->adminRepo->toggleCohortActive($cohort);
    }

    /* -------------------- FACULTIES, DEPTS & PROGRAMMES -------------------- */
    public function getProgrammesScreenData(): array
    {
        return [
            'faculties' => $this->adminRepo->getAllFaculties(),
            'departments' => $this->adminRepo->getAllDepartments(),
            'programmes' => $this->adminRepo->getAllProgrammes(),
        ];
    }

    public function saveFaculty(?int $id, string $name, string $code): Faculty
    {
        return $this->adminRepo->upsertFaculty($id, [
            'name' => trim($name),
            'code' => strtoupper(trim($code)),
        ]);
    }

    public function saveDepartment(?int $id, int $facultyId, string $name, string $code): Department
    {
        return $this->adminRepo->upsertDepartment($id, [
            'faculty_id' => $facultyId,
            'name' => trim($name),
            'code' => strtoupper(trim($code)),
        ]);
    }

    public function saveProgramme(?int $id, array $data): Programme
    {
        return $this->adminRepo->upsertProgramme($id, [
            'department_id' => $data['department_id'],
            'name' => trim($data['name']),
            'code' => strtoupper(trim($data['code'])),
            'award_type' => trim($data['degree_awarded'] ?? 'B.Sc.'),
            'duration_years' => (int)($data['duration_years'] ?? 4),
            'is_open_for_admission' => ($data['is_active'] ?? true) ? 1 : 0,
        ]);
    }

    /* -------------------- COURSES -------------------- */
    public function getCoursesScreenData(?int $filterProgrammeId = null): array
    {
        return [
            'programmes' => $this->adminRepo->getAllProgrammes(),
            'courses' => $this->adminRepo->paginateCourses($filterProgrammeId),
            'levels' => $this->adminRepo->getActiveLevels(),
        ];
    }

    /* -------------------- FEE SCHEDULES -------------------- */
    public function getFeeSchedulesScreenData(): array
    {
        return [
            'schedules' => $this->adminRepo->getAllFeeSchedules(),
            'sessions' => $this->adminRepo->getAllSessions(),
            'programmes' => $this->adminRepo->getAllProgrammes(),
            'paymentTypes' => PaymentType::cases(),
            'paymentPlans' => PaymentPlan::cases(),
        ];
    }

    public function saveFeeSchedule(?int $id, array $data): FeeSchedule
    {
        return $this->adminRepo->upsertFeeSchedule($id, [
            'academic_session_id' => $data['academic_session_id'],
            'programme_id' => $data['programme_id'] ?: null,
            'payment_type' => PaymentType::from($data['payment_type']),
            'payment_plan' => PaymentPlan::from($data['payment_plan']),
            'amount' => (float)$data['amount'],
            'is_active' => (bool)($data['is_active'] ?? true),
        ]);
    }

    /* -------------------- COURSE ADVISER ASSIGNMENT -------------------- */
    public function getCourseAdviserScreenData(): array
    {
        return [
            'staffUsers' => $this->adminRepo->getUsersByRole(UserRole::REGISTRY),
            'programmes' => $this->adminRepo->getAllProgrammes(),
            'sessions' => $this->adminRepo->getAllSessions(),
            'levels' => $this->adminRepo->getActiveLevels(),
            'assignments' => $this->adminRepo->getCourseAdviserAssignments(),
        ];
    }

    public function assignCourseAdviser(int $userId, int $programmeId, array $levels, ?int $sessionId, array $whatsappNumbers = []): void
    {
        $user = $this->adminRepo->findUserOrFail($userId);

        if ($user->role !== UserRole::REGISTRY) {
            throw new \DomainException('Only Registry staff accounts can be assigned as Course Advisers.');
        }

        if (empty($levels)) {
            throw new \DomainException('Please select at least one level to assign.');
        }

        $this->adminRepo->upsertCourseAdviser($userId, $programmeId, $levels, $sessionId, $whatsappNumbers);
    }

    public function removeCourseAdviser(int $assignmentId): void
    {
        $this->adminRepo->deleteCourseAdviser($assignmentId);
    }

    /* -------------------- DIRECTORY & PASSWORD RESET -------------------- */
    public function getDirectoryUsers(string $search = '', string $roleFilter = '',
                                      ?int   $cohortId = null): LengthAwarePaginator
    {
        return $this->adminRepo->paginateApplicantsAndStudents($search, $roleFilter, 20, $cohortId);
    }

    public function getUserFullProfile(int $userId): User
    {
        return $this->adminRepo->findUserWithFullProfile($userId);
    }

    public function resetUserPassword(int $userId, string $newPassword): User
    {
        $user = $this->adminRepo->findUserOrFail($userId);
        $user->update(['password' => Hash::make($newPassword)]);

        return $user;
    }

    public function toggleUserActive(int $userId): User
    {
        $user = $this->adminRepo->findUserOrFail($userId);
        $user->update(['is_active' => !$user->is_active]);

        return $user;
    }

    /* -------------------- STAFF ACCOUNTS & RBAC PERMISSIONS -------------------- */
    public function getRolePermissionScreenData(): array
    {
        $staffRoles = array_filter(UserRole::cases(), fn(UserRole $r) => $r->isStaff());

        return [
            'staffRoles' => $staffRoles,
            'permissionsByModule' => $this->adminRepo->getPermissionsGroupedByModule(),
            'staffUsers' => $this->adminRepo->getStaffUsers(),
        ];
    }

    public function getPermissionIdsForRole(string $roleValue): array
    {
        return $this->adminRepo->getPermissionIdsForRole($roleValue);
    }

    public function createOrUpdateStaff(?int $id, array $data): User
    {
        $role = UserRole::from($data['role']);
        if (!$role->isStaff()) {
            throw new DomainException('Invalid staff role selected.');
        }

        $isNew = is_null($id);
        $plainPassword = !empty($data['password']) ? $data['password'] : null;

        $payload = [
            'name' => trim($data['name']),
            'username' => trim($data['username']),
            'email' => trim($data['email']),
            'phone' => isset($data['phone']) && trim($data['phone']) !== '' ? trim($data['phone']) : null,
            'role' => $role,
            'is_active' => (bool)($data['is_active'] ?? true),
        ];

        if ($plainPassword !== null) {
            $payload['password'] = Hash::make($plainPassword);
        }

        return DB::transaction(function () use ($id, $payload, $isNew, $plainPassword) {
            $staff = $this->adminRepo->upsertUser($id, $payload);

            if ($isNew) {
                DB::afterCommit(function () use ($staff, $plainPassword) {
                    $staff->loadMissing('department');

                    $this->notifications->notifyStaffOnboarded(
                        $staff,
                        $staff->role->label(),
                        $plainPassword,
                        $staff->department?->name
                    );
                });
            }

            return $staff;
        });
    }

    public function syncRolePermissions(string $roleValue, array $permissionIds): void
    {
        if ($roleValue === UserRole::SUPER_ADMIN->value) {
            return;
        }

        DB::transaction(fn() => $this->adminRepo->replaceRolePermissions($roleValue, $permissionIds));
    }

    /* -------------------- COURSES -------------------- */
    public function getCourseForEdit(int $courseId): array
    {
        $course = $this->adminRepo->findCourseOrFail($courseId);

        return [
            'id' => $course->id,
            'programme_id' => $course->programme_id,
            'code' => $course->code,
            'title' => $course->title,
            'credit_units' => $course->credit_units,
            'level' => $course->level,
            'semester' => $course->semester,
            'is_elective' => (bool)$course->is_elective,
            'is_active' => (bool)$course->is_active,
        ];
    }

    public function saveCourse(?int $id, array $data): Course
    {
        return $this->adminRepo->upsertCourse($id, [
            'programme_id' => $data['programme_id'],
            'code' => strtoupper(trim($data['code'])),
            'title' => trim($data['title']),
            'credit_units' => (int)$data['credit_units'],
            'level' => (int)$data['level'],
            'semester' => $data['semester'],
            'is_elective' => (bool)($data['is_elective'] ?? false),
            'is_active' => (bool)($data['is_active'] ?? true),
        ]);
    }

    /* -------------------- FEE SCHEDULES -------------------- */
    public function getFeeScheduleForEdit(int $feeId): array
    {
        $fee = $this->adminRepo->findFeeScheduleOrFail($feeId);

        return [
            'id' => $fee->id,
            'academic_session_id' => $fee->academic_session_id,
            'programme_id' => (string)($fee->programme_id ?? ''),
            'payment_type' => $fee->payment_type->value,
            'payment_plan' => $fee->payment_plan->value,
            'amount' => (string)$fee->amount,
            'is_active' => (bool)$fee->is_active,
        ];
    }

    /* -------------------- FACULTIES, DEPTS & PROGRAMMES -------------------- */
    public function getProgrammeForEdit(int $programmeId): array
    {
        $prog = $this->adminRepo->findProgrammeOrFail($programmeId);

        return [
            'id' => $prog->id,
            'department_id' => $prog->department_id,
            'name' => $prog->name,
            'code' => $prog->code,
            'degree_awarded' => $prog->award_type ?? 'B.Sc.',
            'duration_years' => (int)($prog->duration_years ?? 4),
            'is_active' => (bool)$prog->is_open_for_admission,
        ];
    }

    public function getStaffForEdit(int $staffId): array
    {
        $user = $this->adminRepo->findUserOrFail($staffId);

        if (!$user->role?->isStaff()) {
            throw new DomainException('Selected account is not a staff user.');
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username ?? '',
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role->value,
            'is_active' => (bool)$user->is_active,
        ];
    }

    public function getSessionForEdit(int $sessionId): array
    {
        $session = $this->adminRepo->findSessionOrFail($sessionId);

        return [
            'id' => $session->id,
            'name' => $session->name,
            'short_year' => $session->short_year,
            'is_active' => (bool)$session->is_current,
            'admissions_open' => (bool)$session->admissions_open,
        ];
    }

    public function getBiodataLookupOptions(?int $stateId = null): array
    {
        return $this->adminRepo->getBiodataLookupOptions($stateId);
    }

    public function updateUserBiodata(
        int                       $userId,
        array                     $data,
        ?UploadedFile             $passportFile = null,
        ?ApplicationWizardService $wizardService = null
    ): User
    {
        return DB::transaction(function () use ($userId, $data, $passportFile, $wizardService) {
            $user = $this->adminRepo->findUserWithFullProfile($userId);

            unset($data['matric_number'], $data['application_number'], $data['status']);

            $fullName = trim(implode(' ', array_filter([
                $data['first_name'] ?? null,
                $data['middle_name'] ?? null,
                $data['last_name'] ?? null,
            ]))) ?: trim((string)($data['name'] ?? $user->name));

            $this->adminRepo->updateUserIdentity($user, [
                'name' => $fullName,
                'email' => trim($data['email']),
            ]);

            $latestApp = $user->applications->sortByDesc('id')->first();
            if ($latestApp) {
                $this->adminRepo->updateApplicationBiodata($latestApp, $data);

                if ($passportFile && $wizardService) {
                    $wizardService->storeDocument(
                        $latestApp,
                        DocumentType::PASSPORT,
                        $passportFile,
                        bypassEditableCheck: true
                    );
                }
            }

            return $this->adminRepo->findUserWithFullProfile($userId);
        });
    }

    /* -------------------- ADMISSION SUBJECTS -------------------- */
    public function getSubjects(string $search = ''): LengthAwarePaginator
    {
        return $this->adminRepo->paginateSubjects($search);
    }

    public function getSubjectForEdit(int $id): Subject
    {
        return $this->adminRepo->findSubjectOrFail($id);
    }

    public function saveSubject(?int $id, array $data): Subject
    {
        return $this->adminRepo->createOrUpdateSubject($id, $data);
    }

    public function toggleSubjectStatus(int $id): Subject
    {
        $subject = $this->adminRepo->findSubjectOrFail($id);

        return $this->adminRepo->toggleSubjectActive($subject);
    }

    public function deleteSubject(int $id): void
    {
        $subject = $this->adminRepo->findSubjectOrFail($id);

        if (Schema::hasTable('application_subjects')
            && DB::table('application_subjects')->where('subject_id', $id)->exists()
        ) {
            throw new \DomainException("Cannot delete {$subject->name}; it is already referenced on existing applications. Deactivate it instead.");
        }

        $this->adminRepo->deleteSubject($subject);
    }

    public function getAllCohortsForFilter(): Collection
    {
        return $this->adminRepo->getAllCohortsWithSession();
    }

    public function getCourseImportTemplate(): array
    {
        $sampleProgrammeCode = $this->adminRepo->getFirstProgrammeCode() ?? 'CSC';

        return [
            'headers' => ['programme_code', 'code', 'title', 'credit_units', 'level', 'semester', 'is_elective', 'is_active'],
            'rows' => [
                [$sampleProgrammeCode, 'CSC101', 'Introduction to Computer Science', 3, 100, 'First', 0, 1],
                [$sampleProgrammeCode, 'CSC102', 'Problem Solving & Algorithms', 3, 100, 'Second', 0, 1],
                [$sampleProgrammeCode, 'GST101', 'Use of English & Communication', 2, 100, 'First', 1, 1],
            ],
        ];
    }

    public function importCoursesFromSpreadsheet(string $filePath, string $extension, ?int $defaultProgrammeId = null): array
    {
        $rows = $this->parseSpreadsheet($filePath, $extension);

        if (count($rows) < 2) {
            throw new RuntimeException('The uploaded file is empty or missing data rows.');
        }

        $rawHeaders = array_shift($rows);
        $headers = array_map(fn($h) => strtolower(trim((string)$h)), $rawHeaders);

        $requiredColumns = ['code', 'title', 'credit_units', 'level', 'semester'];
        $missing = array_diff($requiredColumns, $headers);

        if (!empty($missing)) {
            throw new RuntimeException('Missing required column(s): ' . implode(', ', $missing));
        }

        $programmeMap = $this->adminRepo->getProgrammeCodeToIdMap();
        $allowedLevels = $this->adminRepo->getActiveLevelCodes();


        $validRecords = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;

            if (empty(array_filter($row, fn($v) => trim((string)$v) !== ''))) {
                continue;
            }

            $data = [];
            foreach ($headers as $colIdx => $colName) {
                if ($colName !== '') {
                    $data[$colName] = isset($row[$colIdx]) ? trim((string)$row[$colIdx]) : '';
                }
            }

            $rowProgCode = strtoupper($data['programme_code'] ?? '');
            $programmeId = $rowProgCode !== ''
                ? ($programmeMap[$rowProgCode] ?? null)
                : $defaultProgrammeId;

            if (!$programmeId) {
                $errors[] = "Row {$rowNum}: Invalid or missing programme_code ('{$rowProgCode}').";
                continue;
            }

            $code = strtoupper($data['code'] ?? '');
            $title = $data['title'] ?? '';
            $units = (int)($data['credit_units'] ?? 0);
            $level = (int)preg_replace('/[^0-9]/', '', (string)($data['level'] ?? ''));

            $semRaw = strtolower($data['semester'] ?? '');
            $semester = match (true) {
                in_array($semRaw, ['first', '1', '1st', 'first semester'], true) => 'First',
                in_array($semRaw, ['second', '2', '2nd', 'second semester'], true) => 'Second',
                default => '',
            };

            if ($code === '' || $title === '') {
                $errors[] = "Row {$rowNum}: Course code and title are required.";
                continue;
            }

            if ($units < self::MIN_CREDIT_UNITS || $units > self::MAX_CREDIT_UNITS) {
                $errors[] = sprintf(
                    'Row %d (%s): Credit units must be between %d and %d.',
                    $rowNum,
                    $code,
                    self::MIN_CREDIT_UNITS,
                    self::MAX_CREDIT_UNITS
                );
                continue;
            }

            if (!in_array($level, $allowedLevels, true)) {
                $errors[] = "Row {$rowNum} ({$code}): Invalid level '{$level}'.";
                continue;
            }

            if ($semester === '') {
                $errors[] = "Row {$rowNum} ({$code}): Semester must be 'First' or 'Second'.";
                continue;
            }

            $validRecords[] = [
                'programme_id' => $programmeId,
                'code' => $code,
                'title' => $title,
                'credit_units' => $units,
                'level' => $level,
                'semester' => $semester,
                'is_elective' => in_array(strtolower($data['is_elective'] ?? '0'), ['1', 'true', 'yes', 'elective'], true),
                'is_active' => !in_array(strtolower($data['is_active'] ?? '1'), ['0', 'false', 'no', 'inactive'], true),
            ];
        }

        $imported = $this->adminRepo->bulkUpsertCourses($validRecords);

        return [
            'imported' => $imported,
            'errors' => $errors,
        ];
    }

    private function parseSpreadsheet(string $path, string $extension): array
    {
        if (class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            return $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        }

        if (in_array($extension, ['csv', 'txt'], true)) {
            $rows = [];
            if (($handle = fopen($path, 'r')) !== false) {
                while (($row = fgetcsv($handle)) !== false) {
                    $rows[] = $row;
                }
                fclose($handle);
            }
            return $rows;
        }

        if ($extension === 'xlsx') {
            return $this->parseNativeXlsx($path);
        }

        throw new RuntimeException('Legacy .xls requires PhpSpreadsheet. Please save as .xlsx or .csv and re-upload.');
    }

    private function parseNativeXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Unable to open the uploaded .xlsx file.');
        }

        $sharedStrings = [];
        if (($sharedXml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $xml = new SimpleXMLElement($sharedXml);
            foreach ($xml->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string)$si->t;
                } else {
                    $text = '';
                    foreach ($si->r as $r) {
                        $text .= (string)$r->t;
                    }
                    $sharedStrings[] = $text;
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Could not read worksheet data from .xlsx file.');
        }

        $xml = new SimpleXMLElement($sheetXml);
        $rows = [];

        foreach ($xml->sheetData->row as $row) {
            $currentRow = [];
            foreach ($row->c as $cell) {
                $cellRef = (string)$cell['r'];
                $colLetters = preg_replace('/[^A-Z]/', '', $cellRef);
                $colIndex = $this->columnLettersToIndex($colLetters);

                $type = (string)$cell['t'];
                $value = isset($cell->v) ? (string)$cell->v : '';

                if ($type === 's' && isset($sharedStrings[(int)$value])) {
                    $value = $sharedStrings[(int)$value];
                } elseif ($type === 'inlineStr' && isset($cell->is->t)) {
                    $value = (string)$cell->is->t;
                }

                $currentRow[$colIndex] = $value;
            }

            if (!empty($currentRow)) {
                $maxCol = max(array_keys($currentRow));
                $normalized = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $normalized[] = $currentRow[$i] ?? '';
                }
                $rows[] = $normalized;
            }
        }

        return $rows;
    }

    private function columnLettersToIndex(string $letters): int
    {
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }
}
