# G1 Readiness and Receiving-Lead Review Request

**Request date:** 2026-12-30; updated 2027-01-02 for the approved project scope.
**Contract:** E-Portal OIDC Provider Integration Contract `1.0.0` (`docs/sso/integration-contract-v1.md`)
**Scope:** E-Portal provider and LMS client only. The E-Library design is retained for a future release. Its registration, implementation and receiving-lead acceptance are deferred.

## Review request

The E-Portal provider team requests receiving-lead review of contract version `1.0.0` and the local conformance evidence listed below.

- **LMS client lead review:** issuer/discovery, exact callback, authorization code with PKCE, claims, eligibility, verified linkage, outages and session lifecycle. Status: **requested — review evidence to be recorded by receiving lead**.
- **E-Library:** no receiving application in this release. Negative tests demonstrate isolation only.

## Decisions for this release

- Retain the E-Portal provider and independent LMS client. Neither depends on Miva. E-Portal requires an active student account, exactly one consistent student record, an issued matriculation number, completed clearance and provisional or active academic status. The rollout must also admit the client and cohort.
- LMS sign-in requires an explicitly verified link to an existing student account. No account creation or matching by email or matriculation number. LMS checks local permissions separately; sign-in does not grant access to courses.
- Each application signs out independently. Central security revocation is enforced on subsequent protected requests, not by global logout. The portal limits are 30 minutes idle, eight hours absolute and 15 minutes since authentication at authorization and exchange. Shorter limits apply where configured or required by token expiry.
- Student password sign-in and recovery close for the selected LMS cohort at cutover. A provider outage must not reopen them. Staff authentication and MFA stay on their existing paths. A controlled pilot and incremental expansion require separate approval.

## G1 readiness evidence packet

| Evidence | Location / result |
|---|---|
| Versioned provider integration contract | `docs/sso/integration-contract-v1.md` v`1.0.0` |
| Synthetic fixture manifest | `docs/sso/fixtures/synthetic-identity-fixtures.v1.json` |
| Portal sign-in and timing | `StudentSignInChallengeTest` and `StudentSessionLimitsTest` in `tests/Feature/Sso/` |
| Operator revocation and lifecycle | `RevokeStudentSsoSessionsTest` and `ProviderLifecycleReferenceTest` in `tests/Feature/Sso/`; operator action, not an automatic reset trigger |
| LMS local regression evidence | `PortalExchangeTest`, `PortalStudentTest`, `PortalAccessTest`, `StudentCutoverTest`, `PortalHistoryTest` and `PortalReconciliationTest` in the LMS `tests/Feature/Integrations/` directory |
| Reference-client conformance | `php artisan test --compact tests/Feature/Sso/ProviderReferenceClientConformanceTest.php` |
| Negative E-Library conformance | `php artisan test --compact tests/Feature/Sso/ProviderLibraryNegativeConformanceTest.php` |
| Provider policy regression | Existing `tests/Feature/Sso/` provider, eligibility, registration, trust, audience, ambiguity and staff regression tests |
| Registration matrix | Contract section 2; LMS only, E-Library unregistered/design-only |
| Secret redaction check | Contract, fixtures and evidence contain no client secrets, private keys, raw tokens or personal records; automated contract test verifies required sections and secret-pattern absence |

## E-Library receiving design — EL-01 through EL-08

This is a proposal for a future application, not receiving-lead acceptance. There is no E-Library runtime, local account store, callback, client registration or launch cohort. Leave E-Library out of client registration and rollout configuration until it exists. The provider's negative tests demonstrate isolation, not a working library.

| Ticket | Required future behavior | Evidence to collect from the future client |
|---|---|---|
| EL-01 | Use a maintained confidential client per environment with its own credentials, exact callback, pinned issuer, discovery and JWKS. No LMS dependency or shared cookie. | Reject LMS or wrong-environment callbacks, credentials and audiences. Demonstrate separate key and credential rotation. |
| EL-02 | Use `openid`, authorization code and PKCE S256. Bind one-time state, nonce, verifier and internal GET destination to the initiating browser. Verify RS256 signature, issuer, single-client audience, nonce, times and authentication age before proceeding. | Separate concurrent tabs; cancellation, replay, uncertain exchange or account change creates no session. Never replay writes or follow an external return URL. |
| EL-03 | Reconcile pre-provisioned library accounts to unique verified `(issuer, sub)` pairs under an approved correspondence process. | Missing, duplicate, reassigned and conflicting links deny without creating or changing an account. Never infer a match from email, name, matriculation number or LMS identity. |
| EL-04 | Require current portal eligibility and matching UserInfo `sub`. The library owns local restrictions, records and resource permissions. UserInfo conveys no profile or registration details. | An eligible student without an explicit entitlement receives no protected content. Missing authoritative facts deny; dependency outages return a retryable 503 without fallback or permanent account changes. |
| EL-05 | Rotate the library session at sign-in. Use revocable server-side state, protected server-held tokens and a Secure, HttpOnly, host-only cookie with CSRF protection. Bound idle and absolute expiry by approved policy and evidence lifetime; no refresh grant. | Only foreground activity extends idle time. Expiry, context change and revocation require fresh authorization. Verify independence from portal and LMS sessions. |
| EL-06 | Require a valid library session, live eligibility and resource permission for protected catalogue, API, reader, download, delegated job and resume actions. Recheck at link issuance and controlled delivery. | After withdrawal, stop further delivery and writes without deleting history. A signed link alone does not prove current access. Document unrecallable downloads and offline copies for explicit owner disposition. |
| EL-07 | End local sessions even during outages. Audit redirects, callback outcomes, revocations and denials using minimal correlation data, excluding tokens and reading activity. Monitor availability and revocation delay. | Exercise outage, recovery, security-event revocation and reinstatement. Old access must not revive. Portal v1 logout ends its own browser session only; no guaranteed back-channel, global or all-device termination. |
| EL-08 | Reconcile the initial account population and rights before an independently controlled, default-off launch. Rehearse disabling library entry, issuance and delivery, revoking local sessions and restoring records without restoring sessions. | Compare record identities and counts before and after rollback. Verify portal and LMS remain unaffected. There is no legacy password flow to restore. Historical migration N/A requires a named owner; initial provisioning is still required. |

Before implementation, record application ownership, stack, URLs, approved provisioning and entitlement sources. The library owner must decide zero-registration access and any additional library restrictions separately from portal eligibility. Security and privacy owners must agree on session timing, propagation, retention and delivery limits. No client can infer those policies from `sub`. Keep these decisions, receiving-lead review, staging evidence and release authorization separate.

## G1 approval submission

Independent G1 approval is a separate gate and is not claimed complete by this request. Approvers must record their own acceptance against the architecture AC contributors (AC-01, AC-07, AC-08, AC-18, AC-35) and confirm:

1. The LMS receiving lead accepts the contract version and compatibility assumptions for this two-application release.
2. Local reference-client conformance results are complete and reproducible.
3. No E-Library implementation or registration has been implied by design-only compatibility review.
4. The EP-06 local lifecycle contract (`lifecycle-contract-v1.md`) and EP-07/08 operations runbook (`operations-runbook-v1.md`) are understood: logout affects the current portal browser session, and application rollout is disabled by default. Cross-client session termination is not guaranteed.
5. Any production rollout remains gated by M-05/G4 and separate written production change authorization.

**Independent approval record:** pending; to be completed by designated G1 approvers outside this local session.
