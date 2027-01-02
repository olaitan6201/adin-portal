<?php

namespace Tests\Feature\Sso;

use Tests\TestCase;

class ProviderOperationsRunbookDocumentTest extends TestCase
{
    public function test_operations_runbook_contains_definitions_recovery_and_no_secret_material(): void
    {
        $path = base_path('docs/sso/operations-runbook-v1.md');
        $this->assertFileExists($path);
        $runbook = (string) file_get_contents($path);

        $this->assertStringContainsString('Runbook version:** `1.0.0`', $runbook);
        $this->assertStringContainsString('## 1. Scope and operating boundaries', $runbook);
        $this->assertStringContainsString('## 2. Audit event definitions', $runbook);
        $this->assertStringContainsString('## 3. Safe correlation and redacted logging', $runbook);
        $this->assertStringContainsString('## 4. Dashboard, health signals and alert routing', $runbook);
        $this->assertStringContainsString('## 5. Bounded dependency retry, timeout and capacity policy', $runbook);
        $this->assertStringContainsString('## 6. Audit retention and access', $runbook);
        $this->assertStringContainsString('## 7. Client credential rotation', $runbook);
        $this->assertStringContainsString('## 8. Signing key rotation and recovery', $runbook);
        $this->assertStringContainsString('## 9. Incident and recovery procedures', $runbook);
        $this->assertStringContainsString('## 10. Rehearsal evidence and pending gates', $runbook);

        foreach ([
            'login',
            'authorization_issued',
            'authorization_denied',
            'authorization_unavailable',
            'token_exchanged',
            'token_exchange_failed',
            'userinfo_accessed',
            'userinfo_denied',
            'security_event',
            'session_terminated',
            'logout',
            'configuration_changed',
            'dependency_failure',
        ] as $event) {
            $this->assertStringContainsString('`'.$event.'`', $runbook);
        }

        $this->assertStringContainsString('X-Correlation-ID', $runbook);
        $this->assertStringContainsString('sso:operations:status --json', $runbook);
        $this->assertStringContainsString('sso:revoke-student <portal-user-id>', $runbook);
        $this->assertStringContainsString('SSO_ELIGIBILITY_ATTEMPTS', $runbook);
        $this->assertStringContainsString('SSO_ELIGIBILITY_RETRY_DELAY_MS', $runbook);
        $this->assertStringContainsString('SSO_ELIGIBILITY_TIMEOUT_MS', $runbook);
        $this->assertStringContainsString('SSO_AUDIT_RETENTION_DAYS', $runbook);
        $this->assertStringContainsString('eligibility_dependency_failure', $runbook);
        $this->assertStringContainsString('token_exchange_failure', $runbook);
        $this->assertStringContainsString('authorization_denial_spike', $runbook);
        $this->assertStringContainsString('signing_key_unavailable', $runbook);
        $this->assertStringContainsString('sso-log', $runbook);
        $this->assertStringContainsString('E-Portal operations on-call', $runbook);
        $this->assertStringContainsString('--rotate-secret', $runbook);
        $this->assertStringContainsString('client_secret_rotated', $runbook);
        $this->assertStringContainsString('passport:keys --force', $runbook);
        $this->assertStringContainsString('single active signing key/JWK', $runbook);
        $this->assertStringContainsString('E-Library remains design-only', $runbook);
        $this->assertStringContainsString('M-04', $runbook);
        $this->assertNoSecretMaterial($runbook);
    }

    private function assertNoSecretMaterial(string $content): void
    {
        $this->assertDoesNotMatchRegularExpression('/-----BEGIN [A-Z ]*PRIVATE KEY-----/', $content);
        $this->assertDoesNotMatchRegularExpression('/\bclient_secret\s*[:=]\s*[A-Za-z0-9._-]{8,}/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\bsk-[A-Za-z0-9]{20,}\b/', $content);
        $this->assertDoesNotMatchRegularExpression('/eyJ[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{10,}/', $content);
        $this->assertDoesNotMatchRegularExpression('/"(access_token|refresh_token|id_token)"\s*:\s*"[^"]+"/', $content);
    }
}
