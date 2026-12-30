<?php

namespace App\Services\Bursary;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\PaymentTransaction as Payment;
use App\Models\StudentRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BursaryReportService
{
    public function getDashboardMetrics(?int $sessionId = null): array
    {
        $session = $sessionId
            ? AcademicSession::find($sessionId)
            : (AcademicSession::where('is_current', true)->first() ?? AcademicSession::first());

        $sid = $session?->id;

        $basePayments = Payment::where('status', PaymentStatus::SUCCESS)
            ->when($sid, fn(Builder $q) => $q->whereHas('application', fn($aq) => $aq->where('academic_session_id', $sid)));

        $todayPayment = (clone $basePayments)->whereDate('paid_at', today())->sum('amount');

        $byType = (clone $basePayments)
            ->select('payment_type', DB::raw('SUM(amount) as total'))
            ->groupBy('payment_type')
            ->pluck('total', 'payment_type');

        $schoolFeesTotal = (float)($byType[PaymentType::SCHOOL_FEES->value] ?? 0);
        $acceptanceTotal = (float)($byType[PaymentType::ACCEPTANCE_FEE->value] ?? 0);
        $applicationTotal = (float)($byType[PaymentType::APPLICATION_FEE->value] ?? 0);

        $studentMetrics = [
            'verified_students' => Application::when($sid, fn($q) => $q->where('academic_session_id', $sid))
                ->whereIn('status', [
                    ApplicationStatus::VERIFIED,
                    ApplicationStatus::OFFERED,
                    ApplicationStatus::ACCEPTED,
                    ApplicationStatus::CLEARED,
                    ApplicationStatus::ENROLLED,
                ])->count(),
            'current_students' => StudentRecord::when($sid, fn($q) => $q->where('entry_session_id', $sid))->count(),
            'todays_payment' => (float)$todayPayment,
            'total_fees_paid' => $schoolFeesTotal + $acceptanceTotal,
            'school_fees' => $schoolFeesTotal,
            'acceptance_fees' => $acceptanceTotal,
        ];

        $applicantMetrics = [
            'total_applicants' => Application::when($sid, fn($q) => $q->where('academic_session_id', $sid))->count(),
            'completed_application' => Application::when($sid, fn($q) => $q->where('academic_session_id', $sid))
                ->where('status', '!=', ApplicationStatus::DRAFT)
                ->count(),
            'total_payment' => $applicationTotal + $acceptanceTotal,
            'application_fees' => $applicationTotal,
            'acceptance_fees' => $acceptanceTotal,
        ];

        return [
            'session' => $session,
            'sessions' => AcademicSession::orderByDesc('id')->get(),
            'studentMetrics' => $studentMetrics,
            'applicantMetrics' => $applicantMetrics,
        ];
    }

    public function queryPayments(array $filters = []): Builder
    {
        return Payment::with([
            'user.studentRecord',
            'application.session',
            'application.approvedProgramme',
            'application.firstChoiceProgramme',
        ])
            ->where('status', PaymentStatus::SUCCESS)
            ->when(!empty($filters['date_from']), fn(Builder $q) => $q->whereDate('paid_at', '>=', $filters['date_from']))
            ->when(!empty($filters['date_to']), fn(Builder $q) => $q->whereDate('paid_at', '<=', $filters['date_to']))
            ->when(!empty($filters['payment_type']), fn(Builder $q) => $q->where('payment_type', $filters['payment_type']))
            ->when(!empty($filters['session_id']), fn(Builder $q) => $q->whereHas('application', fn($aq) => $aq->where('academic_session_id', $filters['session_id'])))
            ->when(!empty($filters['programme_id']), fn(Builder $q) => $q->whereHas('application', function ($aq) use ($filters) {
                $aq->where('approved_programme_id', $filters['programme_id'])
                    ->orWhere(function ($sub) use ($filters) {
                        $sub->whereNull('approved_programme_id')->where('first_choice_programme_id', $filters['programme_id']);
                    });
            }))
            ->when(!empty($filters['application_no']), fn(Builder $q) => $q->whereHas('application', fn($aq) => $aq->where('application_number', 'like', '%' . trim($filters['application_no']) . '%')))
            ->when(!empty($filters['matric_no']), fn(Builder $q) => $q->whereHas('user.studentRecord', fn($sq) => $sq->where('matric_number', 'like', '%' . trim($filters['matric_no']) . '%')))
            ->when(!empty($filters['surname']), fn(Builder $q) => $q->whereHas('application', fn($aq) => $aq->where('last_name', 'like', '%' . trim($filters['surname']) . '%')))
            ->when(!empty($filters['rrr']), fn(Builder $q) => $q->where(function ($sub) use ($filters) {
                $term = trim($filters['rrr']);
                $sub->where('gateway_reference', 'like', "%{$term}%")
                    ->orWhere('reference', 'like', "%{$term}%")
                    ->orWhere('receipt_number', 'like', "%{$term}%");
            }))
            ->latest('paid_at');
    }

    public function getSummaryByFeeType(array $filters = []): Collection
    {
        return $this->queryPayments($filters)
            ->reorder()
            ->select(
                'payment_type',
                DB::raw('COUNT(*) as transaction_count'),
                DB::raw('SUM(amount) as total_amount')
            )
            ->groupBy('payment_type')
            ->get();
    }
}
