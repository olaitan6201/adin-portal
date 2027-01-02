<?php

namespace App\Console\Commands;

use App\Services\Sso\StudentSessionRevocationService;
use Illuminate\Console\Command;

class RevokeStudentSsoSessions extends Command
{
    protected $signature = 'sso:revoke-student {user : Portal user ID}';

    protected $description = 'Revoke SSO sessions for a student';

    public function handle(StudentSessionRevocationService $revocations): int
    {
        $user = $this->argument('user');
        $id = is_string($user) || is_int($user) ? (int) $user : 0;

        if ($id < 1 || (string) $id !== (string) $user || ! $revocations->revokeById($id)) {
            $this->error('Unable to revoke student SSO sessions.');

            return self::FAILURE;
        }

        $this->info('Student SSO sessions revoked.');

        return self::SUCCESS;
    }
}
