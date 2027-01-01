<?php

namespace Tests\Feature\Sso;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class PortalTestCase extends TestCase
{
    use RefreshDatabase;

    protected function migrateDatabases(): void
    {
        // The two undated portal migrations must precede the timestamped alterations.
        $this->artisan('migrate:fresh', ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/create_academic_structure_tables.php',
            'database/migrations/create_admissions_tables.php',
        ]])->assertSuccessful();

        $this->artisan('migrate')->assertSuccessful();
    }
}
