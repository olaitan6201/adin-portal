<?php

namespace Tests\Feature\Sso;

use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Enums\UserRole;
use App\Models\SsoAuditEvent;
use App\Models\User;
use App\Services\Sso\StudentSessionLifecycle;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;

class RevokeStudentSsoSessionsTest extends PortalTestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;

    public function test_revocation_ends_only_the_selected_student_session_and_records_a_redacted_event(): void
    {
        $this->freezeSecond();
        $this->configureOidcProviderState();
        $student = $this->createSyntheticStudent(['remember_token' => 'synthetic-remember'])['user'];
        $other = $this->createSyntheticStudent(['remember_token' => 'other-student'])['user'];
        $this->actingAs($student, 'web')->withSession([
            StudentSessionLifecycle::AUTHENTICATED_AT_KEY => now()->timestamp,
            StudentSessionLifecycle::LAST_ACTIVITY_AT_KEY => now()->timestamp,
        ]);
        $this->get(route('student.dashboard'))->assertOk();

        $this->artisan('sso:revoke-student', ['user' => (string) $student->id])
            ->expectsOutput('Student SSO sessions revoked.')
            ->doesntExpectOutputToContain($student->name)
            ->doesntExpectOutputToContain($student->email)
            ->doesntExpectOutputToContain('synthetic-remember')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'sso_sessions_revoked_at' => now(),
            'remember_token' => null,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $other->id,
            'sso_sessions_revoked_at' => null,
            'remember_token' => 'other-student',
        ]);
        $event = SsoAuditEvent::query()->where('event', SsoAuditEventType::SecurityEvent)->sole();
        $this->assertSame(SsoAuditOutcome::Success, $event->outcome);
        $this->assertSame('session_revoked', $event->reason);
        $this->assertSame($student->getOidcSubject(), $event->subject);
        $this->assertNull($event->client_id);
        $this->assertNull($event->metadata);
        $this->get(route('student.dashboard'))->assertRedirectToRoute('login');
        $this->assertGuest('web');
    }

    public function test_repeating_the_same_cutoff_does_not_duplicate_the_audit_event(): void
    {
        $this->freezeSecond();
        $student = $this->createSyntheticStudent()['user'];
        $arguments = ['user' => (string) $student->id];

        $this->artisan('sso:revoke-student', $arguments)->assertSuccessful();
        $this->artisan('sso:revoke-student', $arguments)->assertSuccessful();

        $this->assertDatabaseCount('sso_audit_events', 1);
        $this->assertDatabaseHas('users', ['id' => $student->id, 'sso_sessions_revoked_at' => now()]);
    }

    public function test_a_later_cutoff_is_preserved_while_clearing_a_new_remember_token(): void
    {
        $this->freezeSecond();
        $later = now()->addSecond();
        $student = $this->createSyntheticStudent([
            'sso_sessions_revoked_at' => $later,
            'remember_token' => 'new-remember',
        ])['user'];

        $this->artisan('sso:revoke-student', ['user' => (string) $student->id])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'sso_sessions_revoked_at' => $later,
            'remember_token' => null,
        ]);
        $this->assertDatabaseCount('sso_audit_events', 1);
    }

    public static function nonStudentRoles(): iterable
    {
        foreach (UserRole::cases() as $role) {
            if ($role !== UserRole::STUDENT) {
                yield $role->value => [$role];
            }
        }
    }

    #[DataProvider('nonStudentRoles')]
    public function test_non_student_accounts_are_unchanged(UserRole $role): void
    {
        $user = User::factory()->create(['role' => $role, 'remember_token' => 'unchanged']);

        $this->artisan('sso:revoke-student', ['user' => (string) $user->id])
            ->expectsOutput('Unable to revoke student SSO sessions.')
            ->doesntExpectOutputToContain($user->name)
            ->doesntExpectOutputToContain($user->email)
            ->doesntExpectOutputToContain('unchanged')
            ->assertFailed();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'sso_sessions_revoked_at' => null, 'remember_token' => 'unchanged']);
        $this->assertDatabaseCount('sso_audit_events', 0);
    }

    public static function rejectedIds(): array
    {
        return [
            'unknown' => ['2'],
            'zero' => ['0'],
            'negative' => ['-1'],
            'leading zero' => ['01'],
            'signed' => ['+1'],
            'whitespace' => [' 1'],
            'suffix' => ['1abc'],
            'decimal' => ['1.0'],
            'overflow' => [PHP_INT_MAX.'0'],
        ];
    }

    #[DataProvider('rejectedIds')]
    public function test_unknown_or_invalid_ids_do_not_select_a_student(string $id): void
    {
        $this->createSyntheticStudent(['id' => 1, 'remember_token' => 'unchanged']);

        $this->artisan('sso:revoke-student', ['user' => $id])
            ->expectsOutput('Unable to revoke student SSO sessions.')
            ->assertFailed();

        $this->assertDatabaseHas('users', ['id' => 1, 'sso_sessions_revoked_at' => null, 'remember_token' => 'unchanged']);
        $this->assertDatabaseCount('sso_audit_events', 0);
    }
}
