<?php

namespace App\Livewire\Applicant;

use App\Enums\PaymentType;
use App\Services\Admissions\AdmissionReviewService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.applicant')]
#[Title('Provisional Admission Offer')]
class AdmissionOffer extends Component
{
    public function acceptOffer(): void
    {
        $this->redirect(route('applicant.payment', ['type' => PaymentType::ACCEPTANCE_FEE->value]), navigate: true);
    }

    public function render(AdmissionReviewService $reviewService)
    {
        try {
            $data = $reviewService->getApplicantOfferContext(Auth::id());

            return view('livewire.applicant.admission-offer', $data);
        } catch (DomainException $e) {
            session()->flash('status', $e->getMessage());
            $this->redirect(route('applicant.dashboard'), navigate: true);

            return view('livewire.applicant.admission-offer', [
                'application' => null,
                'acceptanceFee' => null,
            ]);
        }
    }
}
