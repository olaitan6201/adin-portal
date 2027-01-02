<?php

namespace App\Services\Sso;

use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Enums\Sso\StudentEligibilityReason;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\LostConnectionException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use PDOException;

class StudentEligibilityService
{
    private const ALLOWED_ACADEMIC_STATUSES = ['provisional', 'active'];

    private const CLEARED_APPLICATION_STATUSES = ['cleared', 'enrolled'];

    public function evaluate(User $user): StudentEligibilityResult
    {
        $role = $user->getRawOriginal('role');
        if ($role instanceof UserRole) {
            $role = $role->value;
        }

        if ($role !== UserRole::STUDENT->value) {
            return StudentEligibilityResult::denied(StudentEligibilityReason::NotStudent);
        }

        if ($user->is_active !== true) {
            return StudentEligibilityResult::denied(StudentEligibilityReason::AccountInactive);
        }

        $attempts = $this->boundedInt('sso-operations.eligibility.attempts', 2, 1, 3);
        $delayMs = $this->boundedInt('sso-operations.eligibility.retry_delay_ms', 100, 0, 500);
        $timeoutMs = $this->boundedInt('sso-operations.eligibility.timeout_ms', 500, 1, 5000);
        $startedAt = hrtime(true);
        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                return $this->evaluateRecords($user, $this->projectionQuery($user)->get());
            } catch (PDOException|LostConnectionException) {
                $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;
                $canRetry = $attempt < $attempts && ($elapsedMs + $delayMs) <= $timeoutMs;
                if ($canRetry) {
                    if ($delayMs > 0) {
                        usleep($delayMs * 1000);
                    }

                    continue;
                }
                app(SsoAuditRecorder::class)->record(
                    SsoAuditEventType::DependencyFailure,
                    SsoAuditOutcome::Unavailable,
                    $user->getOidcSubject(),
                    null,
                    'eligibility_source_unavailable',
                    [
                        'stage' => 'eligibility',
                        'attempts' => $attempt,
                        'retry_delay_ms' => $delayMs,
                        'timeout_ms' => $timeoutMs,
                    ],
                );

                return StudentEligibilityResult::temporaryUnavailable();
            }
        }
    }

    private function evaluateRecords(User $user, $records): StudentEligibilityResult
    {
        if ($records->isEmpty()) {
            return StudentEligibilityResult::denied(StudentEligibilityReason::ProfileMissing);
        }

        if ($records->count() > 1) {
            return StudentEligibilityResult::denied(StudentEligibilityReason::ProfileAmbiguous);
        }

        $record = $records->first();

        if (
            $record->application_id === null
            || $record->application_user_id === null
            || (int) $record->application_user_id !== (int) $user->getKey()
        ) {
            return StudentEligibilityResult::denied(StudentEligibilityReason::ProfileInconsistent);
        }

        if (! in_array($record->academic_status, self::ALLOWED_ACADEMIC_STATUSES, true)) {
            return StudentEligibilityResult::denied(StudentEligibilityReason::ProfileInconsistent);
        }

        if (trim((string) $record->matric_number) === '') {
            return StudentEligibilityResult::denied(StudentEligibilityReason::MatriculationMissing);
        }

        $clearanceResult = $this->clearanceResult($record);
        if ($clearanceResult !== null) {
            return StudentEligibilityResult::denied($clearanceResult);
        }

        return StudentEligibilityResult::eligible(new StudentIdentity(
            (int) $user->getKey(),
            (int) $record->student_record_id,
            $record->cohort_id === null ? null : (int) $record->cohort_id,
        ));
    }

    private function projectionQuery(User $user): Builder
    {
        return DB::table('student_records')
            ->leftJoin('applications', 'applications.id', '=', 'student_records.application_id')
            ->leftJoin('clearance_records', 'clearance_records.application_id', '=', 'applications.id')
            ->where('student_records.user_id', $user->getKey())
            ->select([
                'student_records.id as student_record_id',
                'student_records.application_id',
                'student_records.matric_number',
                'student_records.academic_status',
                'student_records.cohort_id',
                'applications.user_id as application_user_id',
                'applications.status as application_status',
                'applications.cleared_at as application_cleared_at',
                'clearance_records.id as clearance_record_id',
                'clearance_records.cleared_at as clearance_record_cleared_at',
            ])
            ->limit(2);
    }

    private function clearanceResult(object $record): ?StudentEligibilityReason
    {
        $clearedStatus = in_array($record->application_status, self::CLEARED_APPLICATION_STATUSES, true);
        $applicationCleared = $record->application_cleared_at !== null;
        $recordCleared = $record->clearance_record_id !== null
            && $record->clearance_record_cleared_at !== null;

        if ($clearedStatus && $applicationCleared && $recordCleared) {
            return null;
        }

        if ($clearedStatus || $applicationCleared || $recordCleared) {
            return StudentEligibilityReason::ClearanceConflicting;
        }

        return StudentEligibilityReason::ClearanceIncomplete;
    }

    private function boundedInt(string $key, int $default, int $min, int $max): int
    {
        return max($min, min($max, (int) config($key, $default)));
    }
}
