<?php

namespace App\Livewire\Applicant;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Enums\MessageAlertEnum;
use App\Enums\MessageAlertPositionEnum;
use App\Enums\PaymentType;
use App\Models\Application;
use App\Services\Admissions\ApplicationWizardService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.applicant')]
#[Title('Application Form')]
class ApplicationWizard extends Component
{
    use WithFileUploads;

    public int $activeTab = 1;
    public string $saveIndicator = 'All changes saved';
    public array $missingChecklist = [];

    // Form Fields (Bio-data & Identity)
    public string $first_name = '';
    public string $middle_name = '';
    public string $last_name = '';
    public ?string $date_of_birth = null;
    public string $gender = '';
    public string $whatsapp_number = '';
    public ?int $country_id = null;
    public string $nin = '';
    public ?int $state_id = null;
    public ?int $cohort_id = null;
    public ?int $lga_id = null;
    public string $residential_address = '';
    public string $next_of_kin_name = '';
    public string $next_of_kin_phone = '';
    public string $next_of_kin_relationship = '';
    public string $next_of_kin_address = '';

    // Programmes
    public ?int $first_choice_programme_id = null;
    public ?int $second_choice_programme_id = null;

    // Qualifications (Supports 1 or 2 O'Level sittings, 5 to 8 subjects each)
    public string $entry_mode = 'UTME';
    public array $sittings = [];
    public string $prior_institution = '';
    public string $prior_qualification = '';

    // Temporary File Uploads
    public $passport_file;
    public $nin_file;
    public $olevel_file;
    public $degree_file;

    protected Application $application;

    public function boot(ApplicationWizardService $wizardService): void
    {
        $context = $wizardService->getWizardContext(Auth::id(), $this->country_id, $this->state_id);
        $this->application = $context['application'];
    }

    public function mount(ApplicationWizardService $wizardService): void
    {
        $app = $this->application;
        $context = $wizardService->getWizardContext(Auth::id());

        $this->first_name = (string)$app->first_name;
        $this->middle_name = (string)($app->middle_name ?? '');
        $this->last_name = (string)$app->last_name;
        $this->date_of_birth = $app->date_of_birth?->format('Y-m-d');
        $this->gender = (string)($app->gender ?? '');
        $this->whatsapp_number = (string)($app->whatsapp_number ?? '');
        $this->country_id = $app->country_id ?: $context['nigeriaId'];
        $this->nin = (string)($app->nin ?? '');
        $this->state_id = $app->state_id;
        $this->cohort_id = $app->cohort_id;
        $this->lga_id = $app->lga_id;
        $this->residential_address = (string)($app->residential_address ?? '');
        $this->next_of_kin_name = (string)($app->next_of_kin_name ?? '');
        $this->next_of_kin_phone = (string)($app->next_of_kin_phone ?? '');
        $this->next_of_kin_relationship = (string)($app->next_of_kin_relationship ?? '');
        $this->next_of_kin_address = (string)($app->next_of_kin_address ?? '');
        $this->first_choice_programme_id = $app->first_choice_programme_id;
        $this->second_choice_programme_id = $app->second_choice_programme_id;
        $this->entry_mode = (string)($app->entry_mode ?: 'UTME');

        $qual = $app->qualifications_data ?? [];
        $this->prior_institution = $qual['prior_institution'] ?? '';
        $this->prior_qualification = $qual['prior_qualification'] ?? '';

        if (!empty($qual['sittings'])) {
            $this->sittings = $qual['sittings'];
        } else {
            $this->sittings = [$this->blankSitting(prefillCore: true)];
        }

        if (!$app->country_id && $this->country_id) {
            $this->persistDraft($wizardService);
        }

        // Enforce payment gate on load; open Tab 2 automatically right after payment
        if (!$app->hasPaid(PaymentType::APPLICATION_FEE)) {
            $this->activeTab = 1;
        } elseif (blank($app->first_choice_programme_id)) {
            $this->activeTab = 2;
        }
    }

    public function goToTab(int $tab): void
    {
        if ($tab > 1 && !$this->application->hasPaid(PaymentType::APPLICATION_FEE)) {
            showMessageAlert(
                'Please complete your Bio-Data and pay the Application Fee to unlock Programmes, Qualifications, and Document uploads.',
                4500,
                MessageAlertEnum::WARNING,
                MessageAlertPositionEnum::TOP_END
            );
            $this->activeTab = 1;
            return;
        }

        $this->missingChecklist = [];
        $this->activeTab = max(1, min(4, $tab));
    }

    protected function blankSitting(bool $prefillCore = false): array
    {
        return [
            'exam_type' => 'WAEC',
            'exam_year' => '',
            'exam_number' => '',
            'subjects' => [
                ['subject' => $prefillCore ? 'English Language' : '', 'grade' => ''],
                ['subject' => $prefillCore ? 'Mathematics' : '', 'grade' => ''],
                ['subject' => '', 'grade' => ''],
                ['subject' => '', 'grade' => ''],
                ['subject' => '', 'grade' => ''],
            ],
        ];
    }

    public function addSubjectRow(int $sittingIndex, ApplicationWizardService $wizardService): void
    {
        if (!isset($this->sittings[$sittingIndex])) {
            return;
        }

        if (count($this->sittings[$sittingIndex]['subjects']) < 8) {
            $this->sittings[$sittingIndex]['subjects'][] = ['subject' => '', 'grade' => ''];
            $this->persistDraft($wizardService);
        }
    }

    public function removeSubjectRow(int $sittingIndex, int $rowIndex, ApplicationWizardService $wizardService): void
    {
        if (!isset($this->sittings[$sittingIndex])) {
            return;
        }

        // Enforce minimum of 5 rows per sitting
        if (count($this->sittings[$sittingIndex]['subjects']) > 5) {
            unset($this->sittings[$sittingIndex]['subjects'][$rowIndex]);
            $this->sittings[$sittingIndex]['subjects'] = array_values($this->sittings[$sittingIndex]['subjects']);
            $this->persistDraft($wizardService);
        }
    }

    public function addSecondSitting(ApplicationWizardService $wizardService): void
    {
        if (count($this->sittings) < 2) {
            $this->sittings[] = $this->blankSitting(prefillCore: false);
            $this->persistDraft($wizardService);
        }
    }

    public function removeSecondSitting(ApplicationWizardService $wizardService): void
    {
        if (count($this->sittings) > 1) {
            unset($this->sittings[1]);
            $this->sittings = array_values($this->sittings);
            $this->persistDraft($wizardService);
        }
    }

    /**
     * Returns subject names already selected in OTHER rows of the same sitting.
     */
    public function selectedSubjectsInOtherRows(int $sittingIndex, int $currentRowIndex): array
    {
        return collect($this->sittings[$sittingIndex]['subjects'] ?? [])
            ->reject(fn($row, $idx) => $idx === $currentRowIndex)
            ->pluck('subject')
            ->filter()
            ->all();
    }

    public function updatedCountryId(): void
    {
        $this->state_id = null;
        $this->lga_id = null;
    }

    public function updatedStateId(): void
    {
        $this->lga_id = null;
    }

    public function updated(string $property, ApplicationWizardService $wizardService): void
    {
        if (str_ends_with($property, '_file') || $property === 'activeTab') {
            return;
        }

        $this->persistDraft($wizardService);
    }

    protected function persistDraft(ApplicationWizardService $wizardService): void
    {
        if (!$this->application->isEditable()) {
            return;
        }

        $wizardService->autoSaveDraft($this->application, [
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name ?: null,
            'last_name' => $this->last_name,
            'date_of_birth' => $this->date_of_birth ?: null,
            'gender' => $this->gender ?: null,
            'whatsapp_number' => $this->whatsapp_number ?: null,
            'country_id' => $this->country_id ?: null,
            'nin' => $this->nin ?: null,
            'cohort_id' => $this->cohort_id ?: null,
            'state_id' => $this->state_id ?: null,
            'lga_id' => $this->lga_id ?: null,
            'residential_address' => $this->residential_address ?: null,
            'next_of_kin_name' => $this->next_of_kin_name ?: null,
            'next_of_kin_phone' => $this->next_of_kin_phone ?: null,
            'next_of_kin_relationship' => $this->next_of_kin_relationship ?: null,
            'next_of_kin_address' => $this->next_of_kin_address ?: null,
            'first_choice_programme_id' => $this->first_choice_programme_id,
            'second_choice_programme_id' => $this->second_choice_programme_id ?: null,
            'entry_mode' => $this->entry_mode,
            'qualifications_data' => [
                'sittings' => $this->sittings,
                'prior_institution' => $this->prior_institution,
                'prior_qualification' => $this->prior_qualification,
            ],
        ]);

        $this->application->refresh();
        $this->saveIndicator = 'Draft saved at ' . now()->format('H:i:s');
    }

    protected function documentSlotConfig(string $slot): array
    {
        return match ($slot) {
            'passport' => [
                'property' => 'passport_file',
                'type' => DocumentType::PASSPORT,
                'rules' => 'required|image|mimes:jpg,jpeg,png|max:1024',
                'label' => 'Passport photograph',
            ],
            'nin' => [
                'property' => 'nin_file',
                'type' => DocumentType::NIN,
                'rules' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
                'label' => 'NIN document',
            ],
            'olevel' => [
                'property' => 'olevel_file',
                'type' => DocumentType::OLEVEL,
                'rules' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
                'label' => "O'Level result",
            ],
            'degree' => [
                'property' => 'degree_file',
                'type' => DocumentType::DEGREE,
                'rules' => 'required|file|mimes:jpg,jpeg,png,pdf|max:3072',
                'label' => 'Degree/Diploma',
            ],
            default => throw new \InvalidArgumentException("Invalid document slot [{$slot}]."),
        };
    }

    public function updatedPassportFile(): void
    {
        $this->validateOnly('passport_file', ['passport_file' => $this->documentSlotConfig('passport')['rules']]);
    }

    public function updatedNinFile(): void
    {
        $this->validateOnly('nin_file', ['nin_file' => $this->documentSlotConfig('nin')['rules']]);
    }

    public function updatedOlevelFile(): void
    {
        $this->validateOnly('olevel_file', ['olevel_file' => $this->documentSlotConfig('olevel')['rules']]);
    }

    public function updatedDegreeFile(): void
    {
        $this->validateOnly('degree_file', ['degree_file' => $this->documentSlotConfig('degree')['rules']]);
    }

    public function saveDocument(string $slot, ApplicationWizardService $wizardService): void
    {
        $config = $this->documentSlotConfig($slot);
        $property = $config['property'];

        $this->validate([$property => $config['rules']]);

        try {
            $wizardService->storeDocument($this->application, $config['type'], $this->{$property});

            $this->saveIndicator = "{$config['label']} uploaded";
            showMessageAlert("{$config['label']} uploaded successfully.", 2500, MessageAlertEnum::SUCCESS);
        } catch (\DomainException $e) {
            showMessageAlert($e->getMessage(), 5000, MessageAlertEnum::ERROR);
        } finally {
            $this->reset($property);
        }
    }

    public function cancelPendingDocument(string $slot): void
    {
        $property = $this->documentSlotConfig($slot)['property'];
        $this->reset($property);
        $this->resetValidation($property);
    }

    /**
     * Step 1 Gate: Validates Bio-Data and redirects to Application Fee payment if unpaid,
     * or advances directly to Tab 2 (Programmes) if already paid.
     */
    public function proceedFromBioData(ApplicationWizardService $wizardService): void
    {
        $this->persistDraft($wizardService);
        $this->application->refresh();

        $this->missingChecklist = $wizardService->validateBioDataBeforePayment($this->application);

        if (!empty($this->missingChecklist)) {
            $count = count($this->missingChecklist);
            $preview = implode(', ', array_slice($this->missingChecklist, 0, 3));
            $more = $count > 3 ? ' (+ ' . ($count - 3) . ' more)' : '';

            showMessageAlert(
                "Please complete {$count} required Bio-Data field(s): {$preview}{$more}.",
                5000,
                MessageAlertEnum::WARNING,
                MessageAlertPositionEnum::TOP_END
            );
            return;
        }

        if (!$this->application->hasPaid(PaymentType::APPLICATION_FEE)) {
            $this->redirect(
                route('applicant.payment', ['type' => PaymentType::APPLICATION_FEE->value]),
                navigate: true
            );
            return;
        }

        $this->missingChecklist = [];
        $this->activeTab = 2;
    }

    /**
     * Step 4 Final Submission: Validates full application (Bio-Data + Programmes + O'Level + Docs)
     * and submits for Admissions verification.
     */
    public function submitApplication(ApplicationWizardService $wizardService): void
    {
        if (!$this->application->hasPaid(PaymentType::APPLICATION_FEE)) {
            $this->activeTab = 1;
            return;
        }

        $this->persistDraft($wizardService);
        $this->application->refresh();

        $this->missingChecklist = $wizardService->validateCompletenessBeforePayment($this->application);

        if (!empty($this->missingChecklist)) {
            $count = count($this->missingChecklist);
            $preview = implode(', ', array_slice($this->missingChecklist, 0, 3));
            $more = $count > 3 ? ' (+ ' . ($count - 3) . ' more)' : '';

            showMessageAlert(
                "Please complete {$count} required item(s): {$preview}{$more}.",
                5000,
                MessageAlertEnum::WARNING,
                MessageAlertPositionEnum::TOP_END
            );
            return;
        }

        $this->application->update([
            'status' => ApplicationStatus::SUBMITTED,
            'rejection_reason' => null,
            'submitted_at' => now(),
        ]);

        session()->flash('status', 'Application submitted for verification!');
        showMessageAlert(
            'Application submitted for verification!',
            5000,
            MessageAlertEnum::SUCCESS,
            MessageAlertPositionEnum::TOP_END
        );

        $this->redirect(route('applicant.dashboard'), navigate: true);
    }

    public function render(ApplicationWizardService $wizardService)
    {
        $context = $wizardService->getWizardContext(Auth::id(), $this->country_id, $this->state_id);

        return view('livewire.applicant.application-wizard', [
            'application' => $context['application'],
            'programmes' => $context['programmes'],
            'applicationFee' => $context['applicationFee'],
            'countries' => $context['countries'],
            'nigeriaId' => $context['nigeriaId'],
            'cohorts' => $context['cohorts'],
            'states' => $context['states'],
            'lgas' => $context['lgas'],
            'subjects' => $context['subjects'],
            'uploadedDocs' => $context['application']->documents->keyBy(fn($d) => $d->document_type->value),
            'hasPaidApplicationFee' => $context['application']->hasPaid(PaymentType::APPLICATION_FEE),
        ]);
    }
}
