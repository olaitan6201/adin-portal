# Provider Operations and Recovery Runbook

**Runbook version:** `1.0.0`
**Owner:** E-Portal provider integration owner with operations
**Environment:** local only in this rehearsal; production activation remains gated by M-05/G4 and separate written change authorization.
**E-Library status:** design-only and unimplemented; no E-Library registration, implementation or operational exercise has been performed.

## 1. Scope and operating boundaries

This runbook covers E-Portal provider auditing, redacted logging, operational health signals, bounded dependency failure policy, client credential rotation and provider signing-key rotation/recovery for the local OIDC provider.

- Only synthetic student/staff fixtures and local databases are used for rehearsal evidence.
- No raw authorization codes, access tokens, ID tokens, refresh tokens, passwords, private keys, client secrets, email addresses or names are recorded in the SSO audit stream, SSO log channel or health output.
- Identity subjects in the audit stream are opaque provider subjects (`adin-u-<64 hex>` derived by the provider contract) and never profile data.
- This release covers E-Portal and LMS only. E-Library remains design-only; its operational checks are deferred.
- Verify rotation, load and recovery with LMS at M-04. Key custody and inactive deployment require separate approval before M-05. G4 and written production change authorization are required before activation.

## 2. Audit event definitions

Audit events are stored in `sso_audit_events` with UUIDv7 identifiers, event type, outcome, optional bounded reason, opaque subject, provider client ID, correlation ID, allowlisted metadata and creation time. The same redacted record is sent to the dedicated `sso` log channel.

| Event | Outcomes | Bounded reasons | Allowlisted metadata | Trigger |
|---|---|---|---|---|
| `login` | `success` | `portal_login` | none | Student portal login |
| `authorization_issued` | `success` | `authorization_code_issued` | none | Provider issues an authorization code after eligibility/consent |
| `authorization_denied` | `denied` | `subject_unavailable`, `session_revoked`, `eligibility_denied`, `consent_denied` | none | Student eligibility, session or consent denial |
| `authorization_unavailable` | `unavailable` | `eligibility_source_unavailable` | none | Eligibility source outage during authorization |
| `token_exchanged` | `success` | `authorization_code` | `scope_count` | Successful code redemption |
| `token_exchange_failed` | `unavailable`, `denied`, `failure` | Controlled OAuth error type such as `temporarily_unavailable` or `invalid_grant` | `http_status` | Failed code redemption |
| `userinfo_accessed` | `success` | `userinfo` | `scope_count` | Successful restricted UserInfo access |
| `userinfo_denied` | `denied`, `unavailable` | `unsupported_subject`, `session_revoked`, `eligibility_denied`, `eligibility_source_unavailable` | none | UserInfo denial or outage |
| `security_event` | `success` | `session_revoked` | none | Student session revocation marker recorded |
| `session_terminated` | `success` | `account_unavailable`, `idle_expired`, `absolute_expired`, `revoked`, `eligibility_denied` | none | Student portal session ended by lifecycle enforcement |
| `logout` | `success` | `oidc_logout`, `portal_logout` | none | Student logout, with client ID when correlated to OIDC logout |
| `configuration_changed` | `changed` | `client_registered`, `client_updated`, `client_secret_rotated` | `client_key`, `created`, `changed_fields`, `secret_rotated` | Client registration/rotation change |
| `dependency_failure` | `unavailable` | `eligibility_source_unavailable` | `stage`, `attempts`, `retry_delay_ms`, `timeout_ms` | Eligibility dependency failure after bounded attempts/timeout |

## 3. Safe correlation and redacted logging

- Correlation ID source: validated `X-Correlation-ID` header matching `[A-Za-z0-9._-]{8,64}`, otherwise a generated UUIDv7. The ID is stored on the request and reused for every event in that request.
- Redaction rules: allowlisted metadata keys and values, bounded safe reasons/client IDs, opaque subject only, and no request bodies, authorization codes, tokens, secrets or profile fields.
- SSO log channel: `storage_path('logs/sso.log')` via daily rotation (default 14 days, configurable with `SSO_LOG_DAYS`); channel name is `sso`.
- Example redacted success event:

```json
{
  "correlation_id": "syn-corr-audit-0001",
  "event": "authorization_issued",
  "outcome": "success",
  "reason": "authorization_code_issued",
  "subject": "<opaque-subject>",
  "client_id": "<provider-client-id>",
  "metadata": null
}
```

- Example redacted denial and failure events:

```json
{
  "correlation_id": "syn-corr-failure-0001",
  "event": "token_exchange_failed",
  "outcome": "unavailable",
  "reason": "temporarily_unavailable",
  "subject": null,
  "client_id": "<provider-client-id>",
  "metadata": {"http_status": 503}
}
```

```json
{
  "correlation_id": "syn-corr-failure-0001",
  "event": "dependency_failure",
  "outcome": "unavailable",
  "reason": "eligibility_source_unavailable",
  "subject": "<opaque-subject>",
  "client_id": null,
  "metadata": {
    "stage": "eligibility",
    "attempts": 2,
    "retry_delay_ms": 0,
    "timeout_ms": 500
  }
}
```

- Example configuration change (never contains the secret value):

```json
{
  "correlation_id": "<uuid7-or-request-correlation>",
  "event": "configuration_changed",
  "outcome": "changed",
  "reason": "client_secret_rotated",
  "subject": null,
  "client_id": "<provider-client-id>",
  "metadata": {"client_key": "lms", "secret_rotated": true}
}
```

## 4. Dashboard, health signals and alert routing

Run `php artisan sso:operations:status --json` (or `--window=<minutes>`; window is clamped to 1–1440, default 15). The snapshot includes only redacted counts, signing-key readiness, alerts, alert route and responsible responder.

Dashboard panels should show the following signals over a rolling window:

- `total_events`, `authorization_issued`, `authorization_denied`, `authorization_unavailable`
- `token_exchanged`, `token_exchange_failed`, `userinfo_accessed`, `userinfo_denied`
- `security_events`, `sessions_terminated`, `logouts`, `configuration_changes`, `dependency_failures`
- `signing_key` (`ready` or `unavailable`) and alert list

Alert rules and defaults:

| Alert | Condition | Default threshold | Configuration |
|---|---|---|---|
| `signing_key_unavailable` | Signing key not readable/parsable | Any unhealthy snapshot | Key files present and readable |
| `eligibility_dependency_failure` | Dependency failure events in window | 1 | `SSO_ALERT_DEPENDENCY_THRESHOLD` |
| `token_exchange_failure` | Token exchange failures in window | 5 | `SSO_ALERT_TOKEN_FAILURE_THRESHOLD` |
| `authorization_denial_spike` | Authorization denials in window | 20 | `SSO_ALERT_DENIAL_THRESHOLD` |

- Status semantics: `ok` when signing key is ready and no alerts; `degraded` when alerts exist; `unhealthy` when the signing key is unavailable.
- Command exit code: `0` only for `ok`; non-zero for `degraded` or `unhealthy` so scheduled checks can route failures.
- Alert route: `sso-log` by default (`SSO_ALERT_ROUTE`), consumed by operations from the redacted SSO log channel.
- Responsible responder: `E-Portal operations on-call` by default (`SSO_RESPONSIBLE_RESPONDER`). Escalate key unavailability and dependency failures immediately; route repeated token exchange failures to the provider integration owner and receiving client lead.

## 5. Bounded dependency retry, timeout and capacity policy

Eligibility evaluation uses one read-only projection query per attempt with a bounded retry budget:

| Setting | Default | Bounds | Configuration |
|---|---|---|---|
| `attempts` | 2 | 1–3 | `SSO_ELIGIBILITY_ATTEMPTS` |
| `retry_delay_ms` | 100 | 0–500 | `SSO_ELIGIBILITY_RETRY_DELAY_MS` |
| `timeout_ms` | 500 | 1–5000 | `SSO_ELIGIBILITY_TIMEOUT_MS` |

- Before retrying, the provider checks the elapsed retry budget plus the next delay; if it would exceed `timeout_ms`, no further attempt or sleep occurs.
- The retry budget is an application-level bound; database connect/statement timeouts remain an infrastructure configuration and must be set below the request timeout in deployed environments.
- Failure is controlled and fail-closed: authorization returns a controlled unavailable error, token exchange returns HTTP 503 `temporarily_unavailable`, no access token is issued, and eligibility outage is audited as `dependency_failure` plus `token_exchange_failed`.
- Capacity policy: each authorization/evaluation performs at most three bounded queries synchronously; no background retry queue or unbounded retry loop is used, preventing retry amplification. Scale database connections and request concurrency to the measured staging baseline at M-04.

## 6. Audit retention and access

- SSO audit retention default is 90 days (`SSO_AUDIT_RETENTION_DAYS`); the `sso` daily log channel defaults to 14 days (`SSO_LOG_DAYS`).
- Update retention values during production gating with the approved privacy/operations policy; do not claim institutional approval from local defaults.
- Access to audit records and logs is restricted to authorized operations/security responders; exports must remain redacted and must not include tokens, secrets or profile records.

## 7. Client credential rotation

Rehearsed locally with the `lms` client and synthetic fixtures:

1. Confirm the receiving client and provider operator are ready to update configuration atomically.
2. Run `php artisan sso:client:register lms --rotate-secret --credential-file=<path-outside-repository>`.
3. Read the generated credential file (mode 0600), update the receiving client's local secret configuration, and delete the credential file after secure transfer when no longer needed.
4. Verify the old secret is rejected with HTTP 401 `invalid_client`; verify a fresh authorization-code exchange succeeds with the new secret.
5. Confirm audit event `configuration_changed` with reason `client_secret_rotated` and metadata `secret_rotated: true`; verify no secret appears in console output, audit rows or logs.
6. If verification fails, restore the previous receiving configuration only if the previous secret remains valid; otherwise repeat rotation.

This local rehearsal covers the LMS client only. Rehearse coordinated rotation in authorized staging at M-04. Production rotation requires separate change authorization.

## 8. Signing key rotation and recovery

Supported provider state: the OIDC provider publishes a single active signing key/JWK from `oauth-private.key` and `oauth-public.key` (Passport key path; `passport.private_key`/`passport.public_key` overrides unset locally). There is no dual-key overlap in the current package implementation.

Local isolated rehearsal procedure:

1. Use an isolated temporary key directory with `Passport::loadKeysFrom()`; never use or overwrite local working keys during rehearsal.
2. Generate keys with `php artisan passport:keys --force --length=2048`.
3. Record pre-rotation JWKS `kid`, token issuance, and successful signature verification with the current public key.
4. Perform rotation, clear resolved crypto services/guards in the isolated rehearsal, and fetch JWKS again; verify the `kid` changes and the old `kid` is removed.
5. Verify the old ID token fails signature verification with the new JWKS key, the old access token is rejected by UserInfo with HTTP 401, and a freshly issued token verifies with the new key and works at UserInfo.
6. Confirm health status reports `signing_key: ready` and no private key material appears in console output, audit rows or logs.

Operational rotation and compromise recovery:

- Because only one key/JWK is active, rotate in a coordinated window with receiving clients. Clients may cache JWKS (the JWKS response currently advertises `max-age=86400`), so ensure clients refresh JWKS promptly or wait for cache expiry; old tokens become invalid and users reauthenticate.
- Before a planned rotation, back up the current key pair to an approved secure location with 0600 permissions outside repositories/logs; confirm the backup can restore service before replacing keys.
- For suspected signing-key compromise: rotate immediately, do not restore the old key, revoke affected client credentials if also exposed, force fresh student authentication/revocation as needed, and record the incident timeline and redacted audit correlation evidence.
- For an erroneous rotation where the old key was not compromised: stop issuance, restore the backed-up key pair with 0600 permissions, clear process caches/resolved services by restarting provider workers, verify JWKS `kid` and a synthetic sign-in, and record the recovery event.
- At M-04, verify rotation, load, restore and compromise recovery across E-Portal and LMS. Local provider tests alone do not establish recovery across both applications.

## 9. Incident and recovery procedures

- Dependency outage: expect `degraded` status with `eligibility_dependency_failure`; verify database availability/timeouts, confirm clients receive controlled 503/no token, restore the dependency, then confirm authorization/UserInfo recover.
- Repeated token exchange failures: inspect redacted `token_exchange_failed` reasons, verify client ID/secret/redirect/PKCE configuration, rotate client secret through section 7 if needed, and never log raw client secrets or codes.
- Key unavailable: expect `unhealthy` with `signing_key_unavailable`; restore key files from secure backup with 0600 permissions or perform section 8 rotation, verify health `ready`, and test a synthetic authorization-code flow.
- Security revocation: only an authorized operator may run `php artisan sso:revoke-student <portal-user-id>` for a verified incident. Use the positive decimal E-Portal user ID, not a student record ID, matriculation number or LMS ID. An invalid, missing or non-student account fails without a change. A reset, compromise report or reassignment does not automatically invoke this command.
- Confirm the `security_event` with reason `session_revoked`. The command clears the remember token and records a cutoff. An unchanged repeat in the same second does not duplicate the event. Check for `session_terminated` when an affected portal session next requests protected content. Earlier codes and tokens must fail at redemption and UserInfo respectively. LMS enforces denial on its next protected check. Require fresh authentication after the cutoff.
- Ordinary logout ends only the current application session. Neither logout nor revocation guarantees instant sign-out across all devices.
- After any incident, capture redacted correlation IDs, event counts and checks performed; do not attach tokens, codes, secrets or personal records to incident notes.

### Application rollout and rollback (EP-08)

The LMS switch defaults off and the cohort list defaults empty. E-Library has no active application or registration. Registration alone does not enable access. For isolated reference tests, use synthetic students and test-only configuration; do not change the real environment to run them.

- `SSO_ROLLOUT_LMS_COHORT_IDS` is a comma-separated list of positive decimal student cohort IDs without whitespace. An empty or malformed list permits no cohort. The current student record determines membership, not a query parameter or the selected dashboard session.
- `SSO_ROLLOUT_LMS_CLIENT_IDS` identifies the approved client registrations. Names are a local/testing fallback only when IDs are absent. A revoked or ambiguously mapped client is denied.
- `SSO_ROLLOUT_LMS_ENTRY_URL` is the application entry page, not the authorization callback. Use an approved HTTPS URL without credentials, query or fragment. HTTP loopback is restricted to local/testing. Never put tokens or student information in the link.
- Rollback: set `SSO_ROLLOUT_LMS_ENABLED=false` in the authorized environment and refresh configuration on every instance, including long-lived workers. Verify the next dashboard render hides the link, authorization and pending consent issue no code, redemption issues no token, and UserInfo denies existing tokens. Check redacted authorization, exchange and UserInfo outcomes. A stale page can still display an old link; the provider checks remain authoritative.
- This switch does not terminate existing LMS sessions or erase records. Coordinate client-side revocation separately. Do not resume access without the responsible owner's authorization. M-05 is inactive only; G4 and separate written production change authorization precede pilot activation.

## 10. Rehearsal evidence and pending gates

Local rehearsal evidence is produced by these automated tests:

- `php artisan test --compact --filter=ProviderRollout`: synthetic dashboard visibility, client and cohort selection, permitted flow, denials and rollback across authorization, consent, redemption and UserInfo.

- `RevokeStudentSsoSessionsTest` and `ProviderLifecycleReferenceTest`: student-only command, repeat handling, redacted audit, session termination, code and token denial, and fresh sign-in.
- `ProviderAuditCorrelationTest`: success flow emits correlated redacted login, configuration, issuance, exchange, UserInfo and logout events; log/audit absence of codes, tokens, secrets and profile data; health status `ok` with dashboard signals.
- `ProviderDependencyFailureAuditTest`: denial, eligibility outage with bounded attempts and `timeout_ms` budget, controlled 503 with no token, alert signals and responsible responder.
- `ProviderClientCredentialRotationTest`: local secret rotation, old secret rejection, new secret success, audited configuration change without secret leakage.
- `ProviderSigningKeyRotationRehearsalTest`: isolated key rotation changes JWKS `kid`, rejects old ID/access tokens, verifies new tokens, reports ready key health and leaks no private key material.

Pending: LMS receiving-lead and independent G1 approval, operations/security acceptance of this runbook and local defaults, M-03/G2 integrated staging and M-04/G3 release-candidate recovery evidence. M-05 requires authorized inactive deployment. Pilot activation requires G4 and separate written production change authorization. Local checks do not grant these approvals.
