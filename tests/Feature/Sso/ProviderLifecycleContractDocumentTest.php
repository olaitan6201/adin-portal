<?php

namespace Tests\Feature\Sso;

use App\Services\Sso\StudentSessionPolicy;
use Tests\TestCase;

class ProviderLifecycleContractDocumentTest extends TestCase
{
    public function test_lifecycle_contract_is_versioned_and_documents_scope_limits_and_recovery(): void
    {
        $path = base_path('docs/sso/lifecycle-contract-v1.md');
        $this->assertFileExists($path);
        $contract = (string) file_get_contents($path);

        $this->assertStringContainsString('**Contract version:** `1.0.0`', $contract);
        $this->assertStringContainsString('## 1. Timing and session policy', $contract);
        $this->assertStringContainsString('## 2. Session subject and state correlation', $contract);
        $this->assertStringContainsString('## 3. Security-event and eligibility scope', $contract);
        $this->assertStringContainsString('## 4. Logout, notification and recovery expectations', $contract);
        $this->assertStringContainsString('## 5. Reference-client results and limitations', $contract);
        $this->assertStringContainsString('Bounded fallback', $contract);
        $this->assertStringContainsString('does not provide back-channel logout delivery, all-device sign-out', $contract);
        $this->assertStringContainsString('Staff sessions are not terminated', $contract);
        $this->assertStringContainsString('M-03/M-04', $contract);
        $this->assertDoesNotMatchRegularExpression('/-----BEGIN [A-Z ]*PRIVATE KEY-----/', $contract);
        $this->assertDoesNotMatchRegularExpression('/\bclient_secret\s*[:=]\s*[A-Za-z0-9._-]{8,}/i', $contract);
        $this->assertDoesNotMatchRegularExpression('/eyJ[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{10,}/', $contract);
    }

    public function test_local_lifecycle_policy_defaults_match_contract_reference_values(): void
    {
        $policy = app(StudentSessionPolicy::class);

        $this->assertSame(1800, $policy->idleSeconds());
        $this->assertSame(28800, $policy->absoluteSeconds());
        $this->assertSame(900, $policy->maxAuthenticationAgeSeconds());
        $this->assertSame(60, $policy->effectiveMaxAge(60));
        $this->assertSame(900, $policy->effectiveMaxAge(null));
        $this->assertSame(0, $policy->effectiveMaxAge(0));
    }
}
