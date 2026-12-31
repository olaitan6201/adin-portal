<?php

namespace Tests\Feature\Sso;

use Admin9\OidcServer\Models\OidcClient;
use App\Enums\Sso\SsoAuditEventType;
use App\Models\SsoAuditEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;
use Tests\TestCase;

class ProviderClientCredentialRotationTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use ObtainsOidcAuthorizationCode;
    use RefreshDatabase;

    private const CALLBACK = 'http://localhost:8000/integrations/oidc/callback';

    private string $firstCredentialPath;

    private string $secondCredentialPath;

    private string $ssoLogPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureOidcProviderState();
        $suffix = bin2hex(random_bytes(6));
        $this->firstCredentialPath = sys_get_temp_dir().'/adin-lms-credential-first-'.$suffix;
        $this->secondCredentialPath = sys_get_temp_dir().'/adin-lms-credential-second-'.$suffix;
        $this->ssoLogPath = sys_get_temp_dir().'/adin-sso-rotation-'.$suffix.'.log';
        config(['logging.channels.sso' => [
            'driver' => 'single',
            'path' => $this->ssoLogPath,
            'level' => 'info',
            'replace_placeholders' => false,
        ]]);
        Log::forgetChannel('sso');
    }

    protected function tearDown(): void
    {
        foreach ([$this->firstCredentialPath, $this->secondCredentialPath, $this->ssoLogPath] as $path) {
            if (file_exists($path)) {
                unlink($path);
            }
        }
        parent::tearDown();
    }

    public function test_client_secret_rotation_rejects_old_secret_and_audits_change_without_leaking(): void
    {
        $created = Artisan::call('sso:client:register', [
            'key' => 'lms',
            '--credential-file' => $this->firstCredentialPath,
        ]);
        $createOutput = Artisan::output();
        $this->assertSame(0, $created);
        $this->assertFileExists($this->firstCredentialPath);
        $this->assertSame(0600, fileperms($this->firstCredentialPath) & 0777);
        $firstSecret = $this->credentialValue($this->firstCredentialPath, 'OIDC_LMS_CLIENT_SECRET');
        $this->assertStringNotContainsString($firstSecret, $createOutput);

        $client = OidcClient::query()->sole();
        $client->plainSecret = $firstSecret;
        $student = $this->createSyntheticStudent();
        $initialVerifier = bin2hex(random_bytes(32));
        $initialCode = $this->obtainAuthorizationCode(
            $client,
            $student['user'],
            self::CALLBACK,
            $initialVerifier,
        );
        $this->redeemCode($client, $initialCode, $initialVerifier, self::CALLBACK)->assertOk();

        $rotated = Artisan::call('sso:client:register', [
            'key' => 'lms',
            '--rotate-secret' => true,
            '--credential-file' => $this->secondCredentialPath,
        ]);
        $rotateOutput = Artisan::output();
        $this->assertSame(0, $rotated);
        $this->assertFileExists($this->secondCredentialPath);
        $this->assertSame(0600, fileperms($this->secondCredentialPath) & 0777);
        $secondSecret = $this->credentialValue($this->secondCredentialPath, 'OIDC_LMS_CLIENT_SECRET');
        $this->assertNotSame($firstSecret, $secondSecret);
        $this->assertStringNotContainsString($firstSecret, $rotateOutput);
        $this->assertStringNotContainsString($secondSecret, $rotateOutput);

        $rotatedClient = OidcClient::query()->sole();
        $oldVerifier = bin2hex(random_bytes(32));
        $oldCode = $this->obtainAuthorizationCode(
            $rotatedClient,
            $student['user'],
            self::CALLBACK,
            $oldVerifier,
        );
        $oldSecretAttempt = $this->post('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => (string) $rotatedClient->getKey(),
            'client_secret' => $firstSecret,
            'code' => $oldCode,
            'redirect_uri' => self::CALLBACK,
            'code_verifier' => $oldVerifier,
        ], ['Accept' => 'application/json']);
        $oldSecretAttempt->assertStatus(401)->assertJsonPath('error', 'invalid_client');
        $this->assertArrayNotHasKey('access_token', $oldSecretAttempt->json());

        $newVerifier = bin2hex(random_bytes(32));
        $newCode = $this->obtainAuthorizationCode(
            $rotatedClient,
            $student['user'],
            self::CALLBACK,
            $newVerifier,
        );
        $rotatedClient->plainSecret = $secondSecret;
        $this->redeemCode($rotatedClient, $newCode, $newVerifier, self::CALLBACK)
            ->assertOk()
            ->assertJsonStructure(['access_token', 'id_token']);

        $changes = SsoAuditEvent::query()
            ->where('event', SsoAuditEventType::ConfigurationChanged)
            ->get();
        $this->assertTrue($changes->contains(fn (SsoAuditEvent $event): bool => $event->reason === 'client_registered'));
        $auditedRotation = $changes->firstWhere('reason', 'client_secret_rotated');
        $this->assertNotNull($auditedRotation);
        $this->assertSame((string) $rotatedClient->getKey(), $auditedRotation->client_id);
        $this->assertSame(['client_key' => 'lms', 'secret_rotated' => true], $auditedRotation->metadata);

        $rawAudit = SsoAuditEvent::query()->get()->toJson();
        $log = (string) file_get_contents($this->ssoLogPath);
        foreach ([$firstSecret, $secondSecret, $oldCode, $newCode] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $rawAudit);
            $this->assertStringNotContainsString($forbidden, $log);
            $this->assertStringNotContainsString($forbidden, $createOutput.$rotateOutput);
        }
    }

    private function credentialValue(string $path, string $name): string
    {
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (str_starts_with($line, $name.'=')) {
                return substr($line, strlen($name) + 1);
            }
        }

        $this->fail('Missing credential key '.$name);
    }
}
