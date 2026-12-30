<?php

namespace App\Livewire\Applicant;

use App\Enums\MessageAlertEnum;
use App\Models\Application;
use App\Models\ClearanceRecord;
use App\Services\Admissions\ClearanceService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.applicant')]
#[Title('Student Clearance & Video KYC')]
class ClearanceChecklist extends Component
{
    public ?Application $application = null;
    public ?ClearanceRecord $clearance = null;

    public string $guarantor_name = '';
    public string $guarantor_phone = '';
    public bool $attestation_agreed = false;

    public function exception($e, $stopPropagation): void
    {
        if ($e instanceof ValidationException) {
            showMessageAlert($e->validator->errors()->first(), 4000, MessageAlertEnum::ERROR);
        }
    }

    public function mount(ClearanceService $clearanceService): void
    {
        try {
            $context = $clearanceService->getApplicantClearanceContext(Auth::id());

            $this->application = $context['application'];
            $this->clearance = $context['clearance'];
            $this->guarantor_name = (string)($this->clearance->guarantor_name ?? '');
            $this->guarantor_phone = (string)($this->clearance->guarantor_phone ?? '');
            $this->attestation_agreed = (bool)$this->clearance->attestation_signed;
        } catch (DomainException $e) {
            session()->flash('status', $e->getMessage());
            $this->redirect(route('applicant.dashboard'), navigate: true);
        }
    }

    public function saveGuarantor(ClearanceService $clearanceService): void
    {
        $this->validate([
            'guarantor_name' => 'required|string|min:3|max:120',
            'guarantor_phone' => 'required|string|min:7|max:25',
        ]);

        try {
            $this->clearance = $clearanceService->submitGuarantor(
                $this->application,
                $this->guarantor_name,
                $this->guarantor_phone
            );

            showMessageAlert('Guarantor details signed and saved!', 3500, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function confirmAttestation(ClearanceService $clearanceService): void
    {
        $this->validate([
            'attestation_agreed' => 'accepted',
        ], [
            'attestation_agreed.accepted' => 'You must tick the declaration checkbox to sign the attestation.',
        ]);

        try {
            $this->clearance = $clearanceService->signAttestation($this->application);

            showMessageAlert('Student Code of Conduct Attestation signed!', 3500, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function render()
    {
        return view('livewire.applicant.clearance-checklist');
    }
}
