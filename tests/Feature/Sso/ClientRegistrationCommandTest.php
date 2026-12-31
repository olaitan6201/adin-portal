<?php

namespace Tests\Feature\Sso;

use Admin9\OidcServer\Models\OidcClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClientRegistrationCommandTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK = 'http://localhost:8000/integrations/oidc/callback';

    public function test_command_registers_lms_client_and_writes_one_time_credentials(): void
    {
        $path = $this->credentialPath('create');

        try {
            $exitCode = Artisan::call('sso:client:register', [
                'key' => 'lms',
                '--credential-file' => $path,
            ]);
            $output = Artisan::output();
            $client = OidcClient::query()->sole();
            $credentials = $this->parseCredentialFile($path);
            $secret = (string) ($credentials['OIDC_LMS_CLIENT_SECRET'] ?? '');

            $this->assertSame(0, $exitCode);
            $this->assertTrue(Str::isUuid((string) $client->getKey()));
            $this->assertSame('Adin LMS (local)', $client->name);
            $this->assertSame([self::CALLBACK], $client->redirect_uris);
            $this->assertSame(['authorization_code'], $client->grant_types);
            $this->assertFalse($client->revoked);
            $this->assertSame((string) $client->getKey(), $credentials['OIDC_LMS_CLIENT_ID'] ?? null);
            $this->assertSame(self::CALLBACK, $credentials['OIDC_LMS_REDIRECT_URI'] ?? null);
            $this->assertGreaterThanOrEqual(40, strlen($secret));
            $this->assertNotSame($secret, (string) $client->secret);
            $this->assertTrue(Hash::check($secret, (string) $client->secret));
            $this->assertStringNotContainsString($secret, $output);
            $this->assertStringNotContainsString('PRIVATE KEY', $output);
            $this->assertSame(0600, fileperms($path) & 0777);
            $this->assertNull(config('passport.private_key'));
            $this->assertNull(config('passport.public_key'));
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }

    public function test_repeat_command_is_idempotent_and_rotation_replaces_secret(): void
    {
        $createPath = $this->credentialPath('create');
        $repeatPath = $this->credentialPath('repeat');
        $rotatePath = $this->credentialPath('rotate');

        try {
            Artisan::call('sso:client:register', ['key' => 'lms', '--credential-file' => $createPath]);
            $first = $this->parseCredentialFile($createPath);
            $client = OidcClient::query()->sole();
            $clientId = (string) $client->getKey();

            $repeatExit = Artisan::call('sso:client:register', ['key' => 'lms', '--credential-file' => $repeatPath]);
            $repeated = OidcClient::query()->sole();

            $this->assertSame(0, $repeatExit);
            $this->assertSame(1, OidcClient::query()->count());
            $this->assertSame($clientId, (string) $repeated->getKey());
            $this->assertFileDoesNotExist($repeatPath);
            $this->assertTrue(Hash::check((string) $first['OIDC_LMS_CLIENT_SECRET'], (string) $repeated->secret));

            $rotateExit = Artisan::call('sso:client:register', [
                'key' => 'lms',
                '--rotate-secret' => true,
                '--credential-file' => $rotatePath,
            ]);
            $output = Artisan::output();
            $rotated = $this->parseCredentialFile($rotatePath);
            $refresh = OidcClient::query()->sole();
            $newSecret = (string) $rotated['OIDC_LMS_CLIENT_SECRET'];

            $this->assertSame(0, $rotateExit);
            $this->assertSame($clientId, (string) $refresh->getKey());
            $this->assertFalse(Hash::check((string) $first['OIDC_LMS_CLIENT_SECRET'], (string) $refresh->secret));
            $this->assertTrue(Hash::check($newSecret, (string) $refresh->secret));
            $this->assertNotSame($newSecret, (string) $first['OIDC_LMS_CLIENT_SECRET']);
            $this->assertStringNotContainsString($newSecret, $output);
            $this->assertSame(0600, fileperms($rotatePath) & 0777);
        } finally {
            foreach ([$createPath, $repeatPath, $rotatePath] as $path) {
                if (file_exists($path)) {
                    unlink($path);
                }
            }
        }
    }

    private function credentialPath(string $label): string
    {
        return sys_get_temp_dir().'/adin-sso-'.$label.'-'.bin2hex(random_bytes(6));
    }

    /**
     * @return array<string, string>
     */
    private function parseCredentialFile(string $path): array
    {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $this->assertIsArray($lines);
        $values = [];

        foreach ($lines as $line) {
            [$name, $value] = array_pad(explode('=', $line, 2), 2, '');
            $values[$name] = $value;
        }

        return $values;
    }
}
