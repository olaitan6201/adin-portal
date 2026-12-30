<?php

namespace App\Livewire\Auth;

use App\Services\Admissions\ApplicantOnboardingService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.auth')]
#[Title('Applicant Registration — ADIN Open University')]
class ApplicantRegister extends Component
{
    public string $first_name = '';
    public string $last_name = '';
    public string $email = '';
    public string $phone = '';
    public string $password = '';
    public string $password_confirmation = '';
    public ?int $selected_programme_id = null;

    public function mount(ApplicantOnboardingService $onboardingService): void
    {
        $programmeId = request()->query('programme');
        $this->selected_programme_id = $onboardingService->resolveValidProgrammeId(
            $programmeId ? (int)$programmeId : null
        );
    }

    public function register(ApplicantOnboardingService $onboardingService): void
    {
        $validated = $this->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        try {
            $user = $onboardingService->registerApplicant($validated, $this->selected_programme_id);
        } catch (DomainException $e) {
            $this->addError('email', $e->getMessage());
            return;
        }

        Auth::login($user);

        $this->redirect(route('applicant.dashboard'), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.applicant-register');
    }
}
