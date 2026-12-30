<?php

namespace App\Services\Admissions;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\AcademicRepository;
use App\Repositories\ApplicationRepository;
use App\Repositories\LookupRepository;
use App\Repositories\UserRepository;
use App\Services\Notifications\PortalNotificationService;
use DomainException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ApplicantOnboardingService
{
    public function __construct(
        protected UserRepository            $users,
        protected AcademicRepository        $academics,
        protected ApplicationRepository     $applications,
        protected LookupRepository          $lookups,
        protected PortalNotificationService $notifications,
    )
    {
    }

    public function resolveValidProgrammeId(?int $requestedProgrammeId): ?int
    {
        if ($requestedProgrammeId && $this->academics->isProgrammeOpen($requestedProgrammeId)) {
            return $requestedProgrammeId;
        }

        return null;
    }

    /**
     * @throws DomainException
     */
    public function registerApplicant(array $data, ?int $selectedProgrammeId = null): User
    {
        $session = $this->academics->getCurrentOpenSession();
        if (!$session) {
            throw new DomainException('Admissions are currently closed for the active academic session.');
        }

        $programmeId = $selectedProgrammeId ?? $this->academics->getDefaultOpenProgrammeId();
        if (!$programmeId) {
            throw new DomainException('No programmes are currently open for admission. Please contact Admissions Support.');
        }

        [$user, $application] = DB::transaction(function () use ($data, $session, $programmeId) {
            $user = $this->users->create([
                'name' => trim("{$data['first_name']} {$data['last_name']}"),
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => UserRole::APPLICANT,
                'is_active' => true,
                'password' => Hash::make($data['password']),
            ]);

            $application = $this->applications->create([
                'user_id' => $user->id,
                'academic_session_id' => $session->id,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'whatsapp_number' => $data['phone'],
                'nationality' => 'Nigerian',
                'status' => ApplicationStatus::DRAFT,
                'country_id' => $this->lookups->getNigeriaId(),
            ]);

            $application->setRelation('user', $user);

            return [$user, $application];
        });

        event(new Registered($user));

        $this->notifications->notifyApplicationStarted($application);

        return $user;
    }
}
