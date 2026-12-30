<?php

namespace App\Livewire\Applicant;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Application;
use App\Services\Admissions\ApplicantDashboardService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.applicant')]
#[Title('Applicant Dashboard')]
class Dashboard extends Component
{
    public function render(ApplicantDashboardService $dashboardService)
    {
        $data = $dashboardService->getDashboardData(Auth::id());

        return view('livewire.applicant.dashboard', $data);
    }

    protected function buildScreeningDocuments(?Application $application): array
    {
        if (!$application) {
            return [];
        }

        $application->loadMissing(['payments']);

        $appFeePayment = $application->payments
            ->where('payment_type', PaymentType::APPLICATION_FEE)
            ->where('status', PaymentStatus::SUCCESS)
            ->first();

        $acceptancePayment = $application->payments
            ->where('payment_type', PaymentType::ACCEPTANCE_FEE)
            ->where('status', PaymentStatus::SUCCESS)
            ->first();

        $canPrintBiodata = $application->status !== ApplicationStatus::DRAFT;

        $canPrintAdmissionLetter = in_array($application->status, [
                ApplicationStatus::OFFERED,
                ApplicationStatus::ACCEPTED,
                ApplicationStatus::CLEARED,
                ApplicationStatus::ENROLLED,
            ], true) || filled($application->approved_programme_id);

        return [
            [
                'title' => 'Applicant Biodata & Screening Form',
                'subtitle' => 'Submitted personal, O-Level & academic profile',
                'available' => $canPrintBiodata,
                'url' => $canPrintBiodata ? route('student.print.biodata') : null,
                'badge' => $canPrintBiodata ? 'Ready' : 'Submit Application First',
            ],
            [
                'title' => 'Application Fee Receipt',
                'subtitle' => $appFeePayment ? "Receipt #{$appFeePayment->receipt_number}" : 'Awaiting payment',
                'available' => (bool)$appFeePayment,
                'url' => $appFeePayment ? route('payments.receipt', $appFeePayment) : null,
                'badge' => $appFeePayment ? 'Paid' : 'Unpaid',
            ],
            [
                'title' => 'Provisional Admission Letter',
                'subtitle' => 'Official offer of admission for physical verification',
                'available' => $canPrintAdmissionLetter,
                'url' => $canPrintAdmissionLetter ? route('student.print.admission-letter') : null,
                'badge' => $canPrintAdmissionLetter ? 'Ready' : 'Pending Offer',
            ],
            [
                'title' => 'Acceptance Fee Receipt',
                'subtitle' => $acceptancePayment ? "Receipt #{$acceptancePayment->receipt_number}" : 'Awaiting acceptance payment',
                'available' => (bool)$acceptancePayment,
                'url' => $acceptancePayment ? route('payments.receipt', $acceptancePayment) : null,
                'badge' => $acceptancePayment ? 'Paid' : 'Unpaid',
            ],
        ];
    }
}
