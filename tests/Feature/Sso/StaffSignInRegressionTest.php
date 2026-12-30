<?php

namespace Tests\Feature\Sso;

use App\Enums\UserRole;
use App\Livewire\Auth\StaffLogin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StaffSignInRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_portal_and_staff_login_pages(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/staff/login')->assertOk();
    }

    public function test_staff_sign_in_still_uses_staff_login_and_reaches_staff_dashboard(): void
    {
        $staff = User::factory()->create([
            'name' => 'Synthetic Registry Officer',
            'username' => 'synthetic_registry',
            'email' => 'synthetic.staff@example.test',
            'role' => UserRole::REGISTRY,
            'is_active' => true,
            'password' => 'synthetic-password',
        ]);

        Livewire::test(StaffLogin::class)
            ->set('username', 'synthetic_registry')
            ->set('password', 'synthetic-password')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('staff.applications.index'));

        $this->assertAuthenticatedAs($staff, 'web');
    }
}
