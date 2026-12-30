<?php

namespace App\Services\Admissions;

use App\Enums\DocumentType;
use App\Enums\PaymentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Repositories\AcademicRepository;
use App\Repositories\ApplicationRepository;
use App\Repositories\FeeRepository;
use App\Repositories\LookupRepository;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ApplicationWizardService
{
    public function __construct(
        protected ApplicationRepository $applications,
        protected AcademicRepository    $academics,
        protected FeeRepository         $fees,
        protected LookupRepository      $lookups,
    )
    {
    }

    public function getWizardContext(int $userId, ?int $selectedCountryId = null, ?int $selectedStateId = null): array
    {
        $application = $this->applications->findActiveByUserId($userId);

        if (!$application) {
            throw new DomainException('No active application found for your account.');
        }

        $countryId = $selectedCountryId ?? $application->country_id ?? $this->lookups->getNigeriaId();
        $stateId = $selectedStateId ?? $application->state_id;

        return [
            'application' => $application,
            'programmes' => $this->academics->getOpenProgrammes(),
            'applicationFee' => $this->fees->findActiveFee(
                $application->academic_session_id,
                PaymentType::APPLICATION_FEE,
                $application->first_choice_programme_id
            ),
            'countries' => $this->lookups->getActiveCountries(),
            'nigeriaId' => $this->lookups->getNigeriaId(),
            'states' => $this->lookups->getStatesByCountry($countryId),
            'lgas' => $this->lookups->getLgasByState($stateId),
            'subjects' => $this->lookups->getActiveSubjects(),
            'cohorts' => $this->lookups->getActiveCohorts($application->academic_session_id),
        ];
    }

    public function autoSaveDraft(Application $application, array $payload): void
    {
        if (!$application->isEditable()) {
            throw new DomainException('This application is locked and cannot be edited.');
        }

        $this->applications->update($application, $payload);
    }

    public function storeDocument(
        Application  $application,
        DocumentType $type,
        UploadedFile $file,
        bool         $bypassEditableCheck = false
    ): ApplicationDocument
    {
        if (!$bypassEditableCheck && !$application->isEditable() && !$type->isClearanceDoc()) {
            throw new DomainException('Application documents cannot be modified at this stage.');
        }

        $existing = $application->documents()->where('document_type', $type)->first();
        if ($existing && Storage::disk('local')->exists($existing->file_path)) {
            Storage::disk('local')->delete($existing->file_path);
        }

        $path = $file->store("applications/{$application->application_number}", 'local');

        return $this->applications->upsertDocument($application->id, $type, [
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'status' => 'uploaded',
            'rejection_note' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);
    }

    /**
     * Step 1 Gate: Validates Bio-Data & Next of Kin fields before allowing Application Fee payment.
     */
    public function validateBioDataBeforePayment(Application $application): array
    {
        $missing = [];

        $requiredFields = [
            'cohort_id' => 'Admission Cohort',
            'first_name' => 'First Name',
            'last_name' => 'Surname',
            'date_of_birth' => 'Date of Birth',
            'gender' => 'Gender',
            'whatsapp_number' => 'WhatsApp Number',
            'country_id' => 'Nationality',
            'residential_address' => 'Residential Address',
            'next_of_kin_name' => 'Next of Kin Full Name',
            'next_of_kin_phone' => 'Next of Kin Phone',
            'next_of_kin_address' => 'Next of Kin Residential Address',
        ];

        foreach ($requiredFields as $field => $label) {
            if (empty($application->{$field})) {
                $missing[] = $label;
            }
        }

        if ((int)$application->country_id === (int)$this->lookups->getNigeriaId()) {
            if (empty($application->nin) || strlen(trim((string)$application->nin)) !== 11) {
                $missing[] = 'NIN (11 Digits)';
            }
            if (empty($application->state_id)) {
                $missing[] = 'State of Origin';
            }
            if (empty($application->lga_id)) {
                $missing[] = 'Local Government Area (LGA)';
            }
        }

        return $missing;
    }

    /**
     * Step 4 Gate: Validates full application (Bio-Data, Programmes, O'Level Sittings & Documents)
     * before final submission to Admissions.
     */
    public function validateCompletenessBeforePayment(Application $application): array
    {
        $missing = $this->validateBioDataBeforePayment($application);

        if (empty($application->first_choice_programme_id)) {
            $missing[] = '1st Choice Programme';
        }

        // Validate O'Level Sittings (1st Sitting requires min 5 subjects + grades)
        $qual = $application->qualifications_data ?? [];
        $sittings = $qual['sittings'] ?? [];
        $firstSitting = $sittings[0] ?? null;

        if (!$firstSitting || empty($firstSitting['exam_year']) || empty($firstSitting['exam_number'])) {
            $missing[] = "1st O'Level Sitting Exam Year & Exam Number";
        }

        $validFirstSubjects = collect($firstSitting['subjects'] ?? [])
            ->filter(fn($row) => !empty($row['subject']) && !empty($row['grade']));

        if ($validFirstSubjects->count() < 5) {
            $missing[] = "At least 5 O'Level subjects and grades in 1st Sitting";
        }

        if ($validFirstSubjects->pluck('subject')->unique()->count() !== $validFirstSubjects->count()) {
            $missing[] = "Duplicate subjects found in 1st O'Level Sitting";
        }

        // If 2nd Sitting is included, ensure exam details & no duplicate subjects
        if (!empty($sittings[1])) {
            $secondSubjects = collect($sittings[1]['subjects'] ?? [])
                ->filter(fn($row) => !empty($row['subject']) && !empty($row['grade']));

            if ($secondSubjects->isNotEmpty() && (empty($sittings[1]['exam_year']) || empty($sittings[1]['exam_number']))) {
                $missing[] = "2nd O'Level Sitting Exam Year & Exam Number";
            }

            if ($secondSubjects->pluck('subject')->unique()->count() !== $secondSubjects->count()) {
                $missing[] = "Duplicate subjects found in 2nd O'Level Sitting";
            }
        }

        $uploadedTypes = $application->documents()->pluck('document_type')->map(fn($t) => $t->value)->all();

        if (!in_array(DocumentType::PASSPORT->value, $uploadedTypes, true)) {
            $missing[] = 'Passport Photograph';
        }
        if (!in_array(DocumentType::NIN->value, $uploadedTypes, true)) {
            $missing[] = 'NIN Slip / ID Card';
        }
        if (!in_array(DocumentType::OLEVEL->value, $uploadedTypes, true)) {
            $missing[] = "O'Level Result (WAEC/NECO/NABTEB)";
        }

        return $missing;
    }
}
