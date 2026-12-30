<?php

namespace Tests\Feature\Sso;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\TestCase;

class OidcAuthorizationEligibilityTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureOidcProviderState();
    }

    public function test_ineligible_accounts_in_existing_portal_sessions_cannot_obtain_codes(): void
    {
        $staff = User::factory()->create(['role' => UserRole::REGISTRY, 'is_active' => true]);
        $missingProfile = User::factory()->create(['role' => UserRole::STUDENT, 'is_active' => true]);
        $inactive = $this->createSyntheticStudent(['is_active' => false])['user'];
        $uncleared = $this->createSyntheticStudent(
            applicationAttributes: ['status' => ApplicationStatus::ACCEPTED, 'cleared_at' => null],
            withClearance: false,
        )['user'];
        $unmatriculated = $this->createSyntheticStudent();
        DB::table('student_records')
            ->where('id', $unmatriculated['studentRecord']->id)
            ->update(['matric_number' => '   ']);

        foreach ([$staff, $missingProfile, $inactive, $uncleared, $unmatriculated['user']] as $user) {
            $this->assertAuthorizationDenied($user);
        }
    }

    public function test_eligibility_loss_after_consent_denies_code_issuance(): void
    {
        $student = $this->createSyntheticStudent();
        $user = $student['user'];
        $client = $this->createSsoClient();
        $verifier = bin2hex(random_bytes(32));
        $redirectUri = 'http://localhost:8000/integrations/oidc/callback';
        $state = bin2hex(random_bytes(16));

        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');
        $query = $this->authorizationQuery($client, $redirectUri, $verifier, $state, bin2hex(random_bytes(16)));
        $consent = $this->get('/oauth/authorize?'.http_build_query($query));
        $consent->assertOk();

        DB::table('clearance_records')
            ->where('id', $student['clearance']->id)
            ->update(['cleared_at' => null]);

        $approval = $this->approveConsent($consent);
        $approval->assertRedirect();
        $this->assertErrorRedirect($approval, $redirectUri, $state, 'access_denied');
    }

    public function test_unavailable_eligibility_source_returns_temporary_unavailable(): void
    {
        $student = $this->createSyntheticStudent();
        $user = $student['user'];
        $client = $this->createSsoClient();
        $verifier = bin2hex(random_bytes(32));
        $redirectUri = 'http://localhost:8000/integrations/oidc/callback';
        $state = bin2hex(random_bytes(16));

        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');
        $query = $this->authorizationQuery($client, $redirectUri, $verifier, $state, bin2hex(random_bytes(16)));
        Schema::rename('clearance_records', 'clearance_records_unavailable');
        try {
            $response = $this->get('/oauth/authorize?'.http_build_query($query));
        } finally {
            Schema::rename('clearance_records_unavailable', 'clearance_records');
        }

        $response->assertRedirect();
        $this->assertErrorRedirect($response, $redirectUri, $state, 'temporarily_unavailable');
    }

    private function assertAuthorizationDenied(User $user): void
    {
        $client = $this->createSsoClient();
        $verifier = bin2hex(random_bytes(32));
        $redirectUri = 'http://localhost:8000/integrations/oidc/callback';
        $state = bin2hex(random_bytes(16));

        $this->seedFreshAuthentication($user);
        $this->actingAs($user, 'web');
        $query = $this->authorizationQuery($client, $redirectUri, $verifier, $state, bin2hex(random_bytes(16)));
        $response = $this->get('/oauth/authorize?'.http_build_query($query));

        $response->assertRedirect();
        $this->assertErrorRedirect($response, $redirectUri, $state, 'access_denied');
    }

    private function assertErrorRedirect(
        TestResponse $response,
        string $redirectUri,
        string $state,
        string $error,
    ): void {
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith($redirectUri.'?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $callback);
        $this->assertSame($error, $callback['error'] ?? null);
        $this->assertSame($state, $callback['state'] ?? null);
        $this->assertArrayNotHasKey('code', $callback);
    }
}
