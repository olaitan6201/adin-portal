<?php

namespace Tests\Feature\Sso;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\TestCase;

class OidcAmbiguousIdentityTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureOidcProviderState();
    }

    public function test_ambiguous_student_identity_cannot_obtain_authorization_code(): void
    {
        $student = $this->createSyntheticStudent();
        $user = $student['user'];

        Schema::rename('student_records', 'student_records_snapshot');
        try {
            Schema::create('student_records', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('application_id')->nullable();
                $table->string('matric_number')->nullable();
                $table->string('academic_status')->default('active');
                $table->unsignedBigInteger('cohort_id')->nullable();
            });
            DB::table('student_records')->insert([
                [
                    'user_id' => $user->id,
                    'application_id' => $student['application']->id,
                    'matric_number' => 'SYN-MAT-AMBIGUOUS-1',
                    'academic_status' => 'active',
                ],
                [
                    'user_id' => $user->id,
                    'application_id' => $student['application']->id,
                    'matric_number' => 'SYN-MAT-AMBIGUOUS-2',
                    'academic_status' => 'active',
                ],
            ]);

            $client = $this->createSsoClient();
            $verifier = bin2hex(random_bytes(32));
            $redirectUri = 'http://localhost:8000/integrations/oidc/callback';
            $state = bin2hex(random_bytes(16));
            $this->seedFreshAuthentication($user);
            $this->actingAs($user, 'web');
            $query = $this->authorizationQuery(
                $client,
                $redirectUri,
                $verifier,
                $state,
                bin2hex(random_bytes(16)),
            );
            $response = $this->get('/oauth/authorize?'.http_build_query($query));
        } finally {
            Schema::dropIfExists('student_records');
            Schema::rename('student_records_snapshot', 'student_records');
        }

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $callback);
        $this->assertSame('access_denied', $callback['error'] ?? null);
        $this->assertSame($state, $callback['state'] ?? null);
        $this->assertArrayNotHasKey('code', $callback);
    }
}
