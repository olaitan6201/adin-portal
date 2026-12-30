<?php

namespace App\Livewire\Auth;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.auth')]
#[Title('Portal Sign In — ADIN Open University')]
class Login extends Component
{
    public string $identifier = '';
    public string $password = '';
    public bool $remember = false;

    public function login(): void
    {
        $this->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $input = trim($this->identifier);
        $throttleKey = Str::transliterate(Str::lower($input) . '|' . request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'identifier' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $user = $this->resolveUser($input);

        if (!$user || !$user->is_active || !Hash::check($this->password, $user->password)) {
            RateLimiter::hit($throttleKey);
            throw ValidationException::withMessages([
                'identifier' => 'These credentials do not match our records or your account is inactive.',
            ]);
        }

        if (!in_array($user->role, [UserRole::APPLICANT, UserRole::STUDENT], true)) {
            throw ValidationException::withMessages([
                'identifier' => 'Administrative staff must sign in via the Staff Portal (/staff/login).',
            ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $this->remember);
        session()->regenerate();

        $destination = $user->role === UserRole::STUDENT
            ? route('student.dashboard')
            : route('applicant.dashboard');

        $this->redirect($destination, navigate: true);
    }

    protected function resolveUser(string $input): ?User
    {
        if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
            return User::where('email', Str::lower($input))->first();
        }

        $normalized = Str::upper($input);

        $studentRecord = StudentRecord::with('user')
            ->where('matric_number', $normalized)
            ->first();

        if ($studentRecord?->user) {
            return $studentRecord->user;
        }

        $application = Application::with('user')
            ->where('application_number', $normalized)
            ->first();

        return $application?->user;
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
