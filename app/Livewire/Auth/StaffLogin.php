<?php

namespace App\Livewire\Auth;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Staff & Administrative Portal Login')]
class StaffLogin extends Component
{
    public string $username = '';
    public string $password = '';
    public bool $remember = false;

    public function authenticate(): void
    {
        $this->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt(['username' => trim($this->username), 'password' => $this->password], $this->remember)) {
            throw ValidationException::withMessages([
                'username' => 'Invalid administrative username or password.',
            ]);
        }

        $user = Auth::user();

        if (!$user->role?->isStaff()) {
            Auth::logout();
            throw ValidationException::withMessages([
                'username' => 'This portal is restricted to authorized University Staff.',
            ]);
        }

        session()->regenerate();

        $target = $user->role->dashboardRoute();

        $this->redirect($target, navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.staff-login');
    }
}
