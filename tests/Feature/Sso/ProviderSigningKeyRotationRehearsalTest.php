<?php

namespace Tests\Feature\Sso;

use Admin9\OidcServer\Services\IdTokenService;
use Admin9\OidcServer\Services\OidcAuthorizationServer;
use Admin9\OidcServer\Services\TokenResponseType;
use App\Http\Controllers\Sso\PortalAccessTokenController;
use App\Models\SsoAuditEvent;
use App\Services\Sso\PortalAuthorizationServer;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Passport;
use League\OAuth2\Server\ResourceServer;
use Tests\Support\CreatesSyntheticStudentSsoFixtures;
use Tests\Support\InteractsWithOidcProvider;
use Tests\Support\ObtainsOidcAuthorizationCode;
use Tests\TestCase;

class ProviderSigningKeyRotationRehearsalTest extends TestCase
{
    use CreatesSyntheticStudentSsoFixtures;
    use InteractsWithOidcProvider;
    use ObtainsOidcAuthorizationCode;
    use RefreshDatabase;

    private const CALLBACK = 'http://localhost:8000/integrations/oidc/callback';

    private ?string $originalKeyPath = null;

    private string $keyDir;

    private string $ssoLogPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalKeyPath = Passport::$keyPath;
        $suffix = bin2hex(random_bytes(6));
        $this->keyDir = sys_get_temp_dir().'/adin-key-rotation-'.$suffix;
        $this->assertTrue(mkdir($this->keyDir, 0700, true));
        $this->ssoLogPath = sys_get_temp_dir().'/adin-sso-key-rotation-'.$suffix.'.log';
        Passport::loadKeysFrom($this->keyDir);
        $this->configureOidcProviderState();
        config(['logging.channels.sso' => [
            'driver' => 'single',
            'path' => $this->ssoLogPath,
            'level' => 'info',
            'replace_placeholders' => false,
        ]]);
        Log::forgetChannel('sso');
        $this->performKeyRotation();
        $this->assertFileExists($this->keyDir.'/oauth-private.key');
        $this->assertFileExists($this->keyDir.'/oauth-public.key');
    }

    protected function tearDown(): void
    {
        Passport::$keyPath = $this->originalKeyPath;
        foreach (glob($this->keyDir.'/*') ?: [] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        if (is_dir($this->keyDir)) {
            rmdir($this->keyDir);
        }
        if (file_exists($this->ssoLogPath)) {
            unlink($this->ssoLogPath);
        }
        parent::tearDown();
    }

    public function test_isolated_signing_key_rotation_changes_jwks_and_keeps_old_tokens_invalid(): void
    {
        $student = $this->createSyntheticStudent();
        $client = $this->createSsoClient(self::CALLBACK);
        $oldVerifier = bin2hex(random_bytes(32));
        $oldCode = $this->obtainAuthorizationCode(
            $client,
            $student['user'],
            self::CALLBACK,
            $oldVerifier,
        );
        $oldToken = $this->redeemCode($client, $oldCode, $oldVerifier, self::CALLBACK);
        $oldToken->assertOk()->assertJsonStructure(['access_token', 'id_token']);
        $oldIdToken = (string) $oldToken->json('id_token');
        $oldAccessToken = (string) $oldToken->json('access_token');
        $oldJwks = $this->getJson('/.well-known/jwks.json')->json();
        $oldKid = (string) ($oldJwks['keys'][0]['kid'] ?? '');
        $this->assertNotSame('', $oldKid);
        $oldKeySet = JWK::parseKeySet($oldJwks, 'RS256');
        $oldSigningKey = reset($oldKeySet);
        $oldClaims = (array) JWT::decode($oldIdToken, $oldSigningKey);
        $this->assertSame($student['user']->getOidcSubject(), $oldClaims['sub']);

        $rotationOutput = $this->performKeyRotation();
        $newJwks = $this->getJson('/.well-known/jwks.json')->json();
        $newKids = array_column($newJwks['keys'] ?? [], 'kid');
        $newKid = (string) ($newKids[0] ?? '');
        $this->assertNotSame('', $newKid);
        $this->assertNotSame($oldKid, $newKid);
        $this->assertNotContains($oldKid, $newKids);
        $newKeySet = JWK::parseKeySet($newJwks, 'RS256');
        $newSigningKey = reset($newKeySet);
        $oldRejected = false;
        try {
            JWT::decode($oldIdToken, $newSigningKey);
        } catch (\Throwable) {
            $oldRejected = true;
        }
        $this->assertTrue($oldRejected);

        $this->withHeader('Authorization', 'Bearer '.$oldAccessToken)
            ->getJson('/oauth/userinfo')
            ->assertStatus(401);

        $newVerifier = bin2hex(random_bytes(32));
        $newCode = $this->obtainAuthorizationCode(
            $client,
            $student['user'],
            self::CALLBACK,
            $newVerifier,
        );
        $newToken = $this->redeemCode($client, $newCode, $newVerifier, self::CALLBACK);
        $newToken->assertOk()->assertJsonStructure(['access_token', 'id_token']);
        $newClaims = (array) JWT::decode((string) $newToken->json('id_token'), $newSigningKey);
        $this->assertSame($student['user']->getOidcSubject(), $newClaims['sub']);
        $this->withHeader('Authorization', 'Bearer '.$newToken->json('access_token'))
            ->getJson('/oauth/userinfo')
            ->assertOk()
            ->assertJsonPath('sub', $student['user']->getOidcSubject());

        $exitCode = Artisan::call('sso:operations:status', ['--json' => true]);
        $snapshot = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(0, $exitCode);
        $this->assertSame('ready', $snapshot['signing_key']);

        $privateKey = (string) file_get_contents($this->keyDir.'/oauth-private.key');
        $rawAudit = SsoAuditEvent::query()->get()->toJson();
        $log = (string) file_get_contents($this->ssoLogPath);
        foreach ([$rotationOutput, $rawAudit, $log] as $surface) {
            $this->assertStringNotContainsString($privateKey, $surface);
            $this->assertStringNotContainsString('-----BEGIN PRIVATE KEY-----', $surface);
            $this->assertStringNotContainsString($oldIdToken, $surface);
            $this->assertStringNotContainsString($oldAccessToken, $surface);
            $this->assertStringNotContainsString((string) $client->plainSecret, $surface);
        }
    }

    private function performKeyRotation(): string
    {
        $exitCode = Artisan::call('passport:keys', ['--force' => true, '--length' => 2048]);
        $output = Artisan::output();
        $this->assertSame(0, $exitCode);
        foreach ([
            IdTokenService::class,
            TokenResponseType::class,
            OidcAuthorizationServer::class,
            PortalAuthorizationServer::class,
            PortalAccessTokenController::class,
            ResourceServer::class,
        ] as $service) {
            $this->app->forgetInstance($service);
        }
        Auth::forgetGuards();
        foreach (Route::getRoutes() as $route) {
            $route->controller = null;
        }

        return $output;
    }
}
