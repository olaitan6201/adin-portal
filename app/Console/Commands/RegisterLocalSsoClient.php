<?php

namespace App\Console\Commands;

use App\Services\Sso\LocalClientRegistrar;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Laravel\Passport\Client;

class RegisterLocalSsoClient extends Command
{
    protected $signature = 'sso:client:local
        {key=lms : Local client key from config/sso-clients.php}
        {--rotate-secret : Replace the stored client secret}
        {--credential-file= : Path receiving generated credentials (0600); required for this command}';

    protected $description = 'Provision an enabled local OIDC client without printing client secrets';

    public function handle(LocalClientRegistrar $registrar): int
    {
        if (! in_array(app()->environment(), (array) config('sso-clients.allowed_environments', []), true)) {
            $this->error('Local SSO client registration is disabled outside approved nonproduction environments.');

            return self::FAILURE;
        }

        $path = $this->option('credential-file');
        if (! is_string($path) || $path === '') {
            $this->error('Pass --credential-file=<path>; client secrets are never printed to console output.');

            return self::FAILURE;
        }

        if (! is_dir(dirname($path)) || ! is_writable(dirname($path))) {
            $this->error('The credential file directory must exist and be writable.');

            return self::FAILURE;
        }

        try {
            $registration = $registrar->provision(
                (string) $this->argument('key'),
                (bool) $this->option('rotate-secret'),
            );
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $client = $registration->client;

        if ($registration->plainSecret !== null) {
            try {
                $this->writeCredentialFile((string) $this->argument('key'), $client, $registration->plainSecret, $path);
            } catch (InvalidArgumentException $exception) {
                $this->error($exception->getMessage());

                return self::FAILURE;
            }
        }

        $this->info(sprintf(
            '%s local OIDC client [%s]: %s',
            $registration->created ? 'Created' : 'Ensured',
            (string) $this->argument('key'),
            (string) $client->getKey(),
        ));
        $this->line('redirect_uris='.implode(',', $client->redirect_uris));
        $this->line('grant_types='.implode(',', $client->grant_types));
        $this->line('client_secret='.($registration->plainSecret !== null ? 'written once to credential file' : 'unchanged'));

        return self::SUCCESS;
    }

    private function writeCredentialFile(string $key, Client $client, string $secret, string $path): void
    {
        $prefix = 'OIDC_'.strtoupper($key);
        $contents = implode("\n", [
            $prefix.'_CLIENT_ID='.$client->getKey(),
            $prefix.'_CLIENT_SECRET='.$secret,
            $prefix.'_REDIRECT_URI='.($client->redirect_uris[0] ?? ''),
            '',
        ]);

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new InvalidArgumentException('Unable to write the credential file.');
        }

        chmod($path, 0600);
    }
}
