# G1 Readiness and Receiving-Lead Review Request

**Request date:** 2026-12-30
**Contract:** E-Portal OIDC Provider Integration Contract `1.0.0` (`docs/sso/integration-contract-v1.md`)
**Scope:** EP-05 handoff for LMS client lead and planned E-Library client lead; independent G1 approver submission packet.

## Review request

The E-Portal provider team requests receiving-lead review of contract version `1.0.0` and the local conformance evidence listed below.

- **LMS client lead review:** compatibility of issuer/discovery, exact callback registration, authorization-code plus PKCE flow, subject/claim strategy, eligibility and error behavior, identity linkage expectations, and planned lifecycle interface. Status: **requested — review evidence to be recorded by receiving lead**.
- **E-Library client lead review:** compatibility for design-only planning and negative local conformance cases. E-Library implementation remains out of scope and unregistered. Status: **requested — review evidence to be recorded by receiving lead**.

## G1 readiness evidence packet

| Evidence | Location / result |
|---|---|
| Versioned provider integration contract | `docs/sso/integration-contract-v1.md` v`1.0.0` |
| Synthetic fixture manifest | `docs/sso/fixtures/synthetic-identity-fixtures.v1.json` |
| Reference-client conformance | `php artisan test --compact tests/Feature/Sso/ProviderReferenceClientConformanceTest.php` |
| Negative E-Library conformance | `php artisan test --compact tests/Feature/Sso/ProviderLibraryNegativeConformanceTest.php` |
| Provider policy regression | Existing `tests/Feature/Sso/` provider, eligibility, registration, trust, audience, ambiguity and staff regression tests |
| Registration matrix | Contract section 2; local LMS only registered; E-Library unregistered/design-only; production templates inactive |
| Secret redaction check | Contract, fixtures and evidence contain no client secrets, private keys, raw tokens or personal records; automated contract test verifies required sections and secret-pattern absence |

## G1 approval submission

Independent G1 approval is a separate gate and is not claimed complete by this request. Approvers must record their own acceptance against the architecture AC contributors (AC-01, AC-07, AC-08, AC-18, AC-35) and confirm:

1. Contract version and compatibility assumptions are accepted by both receiving leads.
2. Local reference-client conformance results are complete and reproducible.
3. No E-Library implementation or registration has been implied by design-only compatibility review.
4. The EP-06 local lifecycle contract (`lifecycle-contract-v1.md`) and EP-07/08 operations runbook (`operations-runbook-v1.md`) are understood: logout affects the current portal browser session, and application rollout is disabled by default. Cross-client session termination is not guaranteed.
5. Any production rollout remains gated by M-05/G4 and separate written production change authorization.

**Independent approval record:** pending; to be completed by designated G1 approvers outside this local session.
