<?php

namespace Tests\Feature\Sso;

use Tests\TestCase;

class ProviderIntegrationContractDocumentTest extends TestCase
{
    public function test_versioned_contract_contains_required_sections_and_no_live_secrets(): void
    {
        $contractPath = base_path('docs/sso/integration-contract-v1.md');
        $this->assertFileExists($contractPath);
        $contract = (string) file_get_contents($contractPath);

        $this->assertStringContainsString('Contract version:** `1.0.0`', $contract);
        $this->assertStringContainsString('## 1. Provider and endpoints', $contract);
        $this->assertStringContainsString('## 2. Client registration references', $contract);
        $this->assertStringContainsString('## 3. Subject and allowed claims', $contract);
        $this->assertStringContainsString('## 4. Authoritative identity and eligibility source', $contract);
        $this->assertStringContainsString('## 5. Controlled error categories', $contract);
        $this->assertStringContainsString('## 6. Planned lifecycle interfaces and limits', $contract);
        $this->assertStringContainsString('## 7. Synthetic fixtures and conformance evidence', $contract);
        $this->assertStringContainsString('## 8. Compatibility assumptions', $contract);
        $this->assertStringContainsString('adin-u-<64 lowercase hexadecimal characters>', $contract);
        $this->assertStringContainsString('sha256("adin-portal-user:" + portal user id)', $contract);
        $this->assertStringContainsString('temporarily_unavailable', $contract);
        $this->assertStringContainsString('invalid_client', $contract);
        $this->assertStringContainsString('E-Library remains design-only', $contract);
        $this->assertNoSecretMaterial($contract);

        $requestPath = base_path('docs/sso/g1-readiness-request.md');
        $this->assertFileExists($requestPath);
        $request = (string) file_get_contents($requestPath);
        $this->assertStringContainsString('G1 Readiness and Receiving-Lead Review Request', $request);
        $this->assertStringContainsString('Status: **requested', $request);
        $this->assertStringContainsString('Independent approval record:** pending', $request);
        $this->assertNoSecretMaterial($request);
    }

    public function test_synthetic_fixture_manifest_is_versioned_redacted_and_covers_required_outcomes(): void
    {
        $fixturesPath = base_path('docs/sso/fixtures/synthetic-identity-fixtures.v1.json');
        $this->assertFileExists($fixturesPath);
        $raw = (string) file_get_contents($fixturesPath);
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('1.0.0', $decoded['contract_version'] ?? null);
        $this->assertSame('local', $decoded['environment'] ?? null);
        $this->assertSame('synthetic-only', $decoded['data_classification'] ?? null);
        $this->assertIsArray($decoded['fixtures'] ?? null);

        $ids = array_column($decoded['fixtures'], 'id');
        $this->assertContains('SYN-STU-ELIGIBLE-CLEARED', $ids);
        $this->assertContains('SYN-STU-ELIGIBLE-PROVISIONAL', $ids);
        $this->assertContains('SYN-STU-DENIED-NON-STUDENT', $ids);
        $this->assertContains('SYN-STU-DENIED-INACTIVE', $ids);
        $this->assertContains('SYN-STU-DENIED-UNCLEARED', $ids);
        $this->assertContains('SYN-STU-DENIED-UNMATRICULATED', $ids);

        foreach ($decoded['fixtures'] as $fixture) {
            $this->assertStringStartsWith('SYN-', (string) ($fixture['id'] ?? ''));
            $matric = (string) ($fixture['matric_number'] ?? 'SYN-MAT-');
            $this->assertTrue($matric === 'blank' || str_starts_with($matric, 'SYN-MAT-'));
            $this->assertArrayHasKey('expected', $fixture);
        }
        $this->assertNoSecretMaterial($raw);
    }

    private function assertNoSecretMaterial(string $content): void
    {
        $this->assertDoesNotMatchRegularExpression('/-----BEGIN [A-Z ]*PRIVATE KEY-----/', $content);
        $this->assertDoesNotMatchRegularExpression('/\bclient_secret\s*[:=]\s*[A-Za-z0-9._-]{8,}/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\bsk-[A-Za-z0-9]{20,}\b/', $content);
        $this->assertDoesNotMatchRegularExpression('/eyJ[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{10,}/', $content);
        $this->assertDoesNotMatchRegularExpression('/"(access_token|refresh_token)"\s*:\s*"[^"]+"/', $content);
    }
}
