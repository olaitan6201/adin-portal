<?php

namespace Tests\Feature\Sso;

use App\Services\Sso\ApplicationRolloutPolicy;
use App\Services\Sso\RolloutActivation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\TestCase;

class ProviderRolloutPolicyTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use RefreshDatabase;

    public function test_default_rollout_is_disabled_and_library_is_unimplemented(): void
    {
        $this->assertFalse((bool) config('sso-rollout.applications.lms.enabled'));
        $this->assertSame([], (array) config('sso-rollout.applications.lms.cohort_ids'));
        $this->assertFalse((bool) config('sso-rollout.applications.elibrary.implemented'));
        $this->assertFalse((bool) config('sso-rollout.applications.elibrary.enabled'));
        $this->assertNull(config('sso-rollout.applications.elibrary.entry_url'));
        $this->assertSame([], (array) config('sso-rollout.applications.elibrary.cohort_ids'));

        $cohort = $this->syntheticRolloutCohort();
        $policy = app(ApplicationRolloutPolicy::class);
        $this->assertDenied($policy->activateForApplication('lms', $cohort->id), 'application_not_enabled');
        $this->assertDenied($policy->activateForApplication('elibrary', $cohort->id), 'application_not_enabled');
    }

    public function test_policy_requires_enabled_application_allowlisted_cohort_and_valid_entry_url(): void
    {
        $cohort = $this->syntheticRolloutCohort();
        $this->enableSyntheticLms([$cohort->id], 'http://localhost:8000/');
        $policy = app(ApplicationRolloutPolicy::class);

        $allowed = $policy->activateForApplication('lms', $cohort->id);
        $this->assertTrue($allowed->allowed);
        $this->assertSame('lms', $allowed->applicationKey);
        $this->assertSame('http://localhost:8000/', $allowed->entryUrl);
        $this->assertSame('Adin LMS', $allowed->label);
        $this->assertNull($allowed->reason);

        $this->assertDenied($policy->activateForApplication('lms', null), 'cohort_not_enabled');
        $this->assertDenied($policy->activateForApplication('lms', $cohort->id + 999), 'cohort_not_enabled');
        $this->assertDenied($policy->activateForApplication('elibrary', $cohort->id), 'application_not_enabled');
        $this->assertDenied($policy->activateForApplication('unknown', $cohort->id), 'application_not_enabled');

        config(['sso-rollout.applications.lms.enabled' => false]);
        $this->assertDenied($policy->activateForApplication('lms', $cohort->id), 'application_not_enabled');

        $this->enableSyntheticLms([$cohort->id], 'https://lms.example.test/');
        $this->assertTrue($policy->activateForApplication('lms', $cohort->id)->allowed);
    }

    public function test_unsafe_or_non_approved_entry_destinations_are_denied(): void
    {
        $cohort = $this->syntheticRolloutCohort();
        $policy = app(ApplicationRolloutPolicy::class);
        $invalidUrls = [
            '',
            'http://example.test/',
            'https://lms.example.test/?access_token=synthetic',
            'https://lms.example.test/#fragment',
            'https://user:pass@lms.example.test/',
            'javascript:alert(1)',
            ' https://lms.example.test/',
            'https://lms.example.test/bad path',
            'https://lms.example.test/invalid\\path',
        ];

        foreach ($invalidUrls as $url) {
            $this->enableSyntheticLms([$cohort->id], $url);
            $this->assertDenied($policy->activateForApplication('lms', $cohort->id), 'entry_destination_invalid');
        }
    }

    public function test_policy_maps_configured_client_id_or_name_to_one_application(): void
    {
        $cohort = $this->syntheticRolloutCohort();
        $client = $this->createClient('Adin LMS (local)');
        $this->enableSyntheticLms([$cohort->id], 'http://localhost:8000/');
        $policy = app(ApplicationRolloutPolicy::class);

        $this->assertSame('lms', $policy->applicationForClient((string) $client->getKey()));
        $this->assertNull($policy->applicationForClient('unknown-client-id'));

        config([
            'sso-rollout.applications.lms.client_names' => [],
            'sso-rollout.applications.lms.client_ids' => [(string) $client->getKey()],
        ]);
        $this->assertSame('lms', $policy->applicationForClient((string) $client->getKey()));
    }

    public function test_only_unambiguous_active_clients_can_use_the_configured_rollout(): void
    {
        $client = $this->createClient('Adin LMS (local)');
        $id = (string) $client->getKey();
        $policy = app(ApplicationRolloutPolicy::class);
        $this->enableSyntheticLms([1], 'https://lms.example.test/');

        config(['sso-rollout.applications.lms.client_ids' => ['another-client']]);
        $this->assertNull($policy->applicationForClient($id));

        config(['app.env' => 'staging', 'sso-rollout.applications.lms.client_ids' => []]);
        $this->assertNull($policy->applicationForClient($id));

        config(['sso-rollout.applications.lms.client_ids' => [$id]]);
        $this->assertSame('lms', $policy->applicationForClient($id));
        config(['sso-rollout.applications.elibrary.client_ids' => [$id]]);
        $this->assertNull($policy->applicationForClient($id));

        config(['sso-rollout.applications.elibrary.client_ids' => []]);
        $client->forceFill(['revoked' => true])->save();
        $this->assertNull($policy->applicationForClient($id));
    }

    public function test_malformed_cohort_list_cannot_enable_an_application(): void
    {
        $this->enableSyntheticLms([12], 'https://lms.example.test/');
        $policy = app(ApplicationRolloutPolicy::class);
        foreach ([[12, 0], ['12other'], ['12'], [12, null]] as $ids) {
            config(['sso-rollout.applications.lms.cohort_ids' => $ids]);
            $this->assertDenied($policy->activateForApplication('lms', 12), 'cohort_not_enabled');
        }
    }

    public function test_http_loopback_entry_is_only_allowed_in_local_or_testing_environment(): void
    {
        $cohort = $this->syntheticRolloutCohort();
        $policy = app(ApplicationRolloutPolicy::class);
        $this->enableSyntheticLms([$cohort->id], 'http://localhost:8000/');
        $originalEnvironment = (string) config('app.env');

        try {
            config(['app.env' => 'production']);
            $this->assertDenied($policy->activateForApplication('lms', $cohort->id), 'entry_destination_invalid');

            $this->enableSyntheticLms([$cohort->id], 'https://lms.example.test/');
            $this->assertTrue($policy->activateForApplication('lms', $cohort->id)->allowed);
        } finally {
            config(['app.env' => $originalEnvironment]);
        }
    }

    /**
     * @param  list<int>  $cohortIds
     */
    private function enableSyntheticLms(array $cohortIds, string $entryUrl): void
    {
        config([
            'sso-rollout.applications.lms.implemented' => true,
            'sso-rollout.applications.lms.enabled' => true,
            'sso-rollout.applications.lms.client_names' => ['Adin LMS (local)'],
            'sso-rollout.applications.lms.client_ids' => [],
            'sso-rollout.applications.lms.cohort_ids' => $cohortIds,
            'sso-rollout.applications.lms.entry_url' => $entryUrl,
        ]);
    }

    private function createClient(string $name): Client
    {
        return app(ClientRepository::class)->createAuthorizationCodeGrantClient(
            $name,
            ['http://localhost:8000/integrations/oidc/callback'],
            true,
        );
    }

    private function assertDenied(RolloutActivation $activation, string $reason): void
    {
        $this->assertFalse($activation->allowed);
        $this->assertSame($reason, $activation->reason);
        $this->assertNull($activation->entryUrl);
    }
}
