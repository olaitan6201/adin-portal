# E-Portal OIDC Provider Lifecycle Contract

**Contract version:** `1.0.0`
**Published:** 2026-12-30
**Status:** Project policy for E-Portal and LMS. Institutional sign-off and operational verification remain separate.
**Scope:** Student sessions and logout only. Staff, applicants and the deferred E-Library are outside this release.

## 1. Timing and session policy

| Item | Local reference default | Configuration | Enforcement |
|---|---|---|---|
| Student portal idle limit | 30 minutes | `SSO_STUDENT_IDLE_MINUTES` | Protected student requests and OIDC authorization; idle expiry ends the portal session |
| Student portal absolute limit | 8 hours | `SSO_STUDENT_ABSOLUTE_MINUTES` | Protected student requests and OIDC authorization; absolute expiry ends the portal session |
| Maximum authentication age | 15 minutes | `SSO_AUTH_MAX_AGE_MINUTES` | Checked during authorization and code redemption; older authentication requires a fresh sign-in |
| OIDC login transaction | 5 minutes | Provider package/`AuthorizationTransactions` | Pending attempts expire and cannot issue codes |
| OIDC authorization code | 10 minutes maximum locally; client redemption remains single-use with PKCE | `PortalAuthorizationServer` | Replay, PKCE mismatch and revoked-session redemption are rejected |

The first three limits are ceilings. Configuration may shorten them, not extend them. At authorization, a shorter client `max_age` applies, and `0` requires fresh authentication. If the central authentication age is exceeded between consent and redemption, the provider consumes the code and returns `invalid_grant` without issuing tokens. The LMS also rejects authentication older than 15 minutes and bounds its independent session by the earliest of its own timeout, token expiry and 15 minutes after exchange. Activity cannot extend that deadline.

## 2. Session subject and state correlation

- The provider's external subject remains the opaque `adin-u-<64 hex>` value derived from the E-Portal user primary key as defined in `integration-contract-v1.md`.
- Portal student session metadata correlates the authenticated portal user with the provider freshness transaction's `auth_time` and generation. Identity or authentication changes invalidate the pending transaction.
- `StudentSessionLifecycle` records authentication on portal login and clears metadata on logout. Staff and applicant accounts do not receive student lifecycle metadata or student expiry enforcement.
- Local session cookie settings remain host-scoped (no parent-domain sharing), HttpOnly, SameSite=Lax, with Secure required for non-local HTTPS deployments and CSRF/origin protection retained on portal state-changing actions.

## 3. Security-event and eligibility scope

- An authorized operator can run `php artisan sso:revoke-student <portal-user-id>` after verifying the student and incident. Credential resets, compromise reports and identity reassignments do not automatically run this command. The service clears the student's remember token and records `users.sso_sessions_revoked_at`. Sessions and pending transactions authenticated at or before that cutoff are revoked. See [the runbook](operations-runbook-v1.md#9-incident-and-recovery-procedures).
- Revocation terminates an existing portal student session on its next protected request, invalidates pending authorization attempts, denies code redemption and UserInfo for tokens issued at or before the boundary, and leaves staff sessions and applicant flows unchanged.
- Restoring eligibility does not undo a security revocation. A revoked LMS session requires a new sign-in. Temporary eligibility denial alone is not a permanent token revocation: if eligibility returns before token expiry, the provider can accept a still-valid token that was not explicitly revoked.
- Student eligibility is rechecked from the authoritative portal records on protected portal student requests (denied or unavailable outcomes fail closed) and at OIDC authorization, consent/resume, token redemption and UserInfo. Ineligible or suspended students cannot create a new client session. Provider evaluation is immediate; client-side propagation timing is a client/M-03/M-04 responsibility.

## 4. Logout, notification and recovery expectations

- `GET/POST /oauth/logout` and `POST /oauth/logout/confirm` end the current portal student browser session using the provider package's validated `id_token_hint`/`client_id` confirmation flow. Post-logout redirect destinations remain unregistered (`[]`) in this local contract; successful logout returns to `/`.
- Provider logout emits `OidcLogoutInitiated` with the portal user identifier and intended `client_id` where one was supplied or derived from a verified hint. This is the supported correlation hook for notification/audit integration.
- **Bounded fallback:** this implementation does not provide back-channel logout delivery, all-device sign-out, or guaranteed cross-client session termination. A portal logout ends the current portal browser session only and does not set a global revocation marker. LMS logout ends only the LMS session. The LMS checks UserInfo on protected requests; verify security-event propagation and recovery at M-03/M-04. No unsupported global/all-device guarantee is claimed.
- Logout is idempotent for the student's browser session: once the portal session is ended, replaying an old pending consent credential with the previous browser cookie fails with a rejected transaction, while a fresh authentication can establish a new session. Expired or mismatched logout hints show confirmation or redirect to `/` without silently ending another user's session.
- Staff sessions are not terminated or modified by student logout, student revocation or student eligibility enforcement.

## 5. Reference-client results and limitations

Automated local reference tests cover: portal login metadata, idle and absolute expiry, maximum authentication age reauthentication, security-event revocation of portal sessions/tokens/codes/pending attempts, eligibility suspension and reinstatement, pending-attempt invalidation after logout, `id_token_hint` logout correlation and staff isolation. See `ProviderLifecycleReferenceTest` and `RevokeStudentSsoSessionsTest` in `tests/Feature/Sso/` for lifecycle and operator-command coverage.

Limitations recorded for receiving teams:

- `StudentSessionLimitsTest` covers expiry ceilings, tighter settings and delayed code redemption. Production timing, event integration and propagation still need operational evidence.
- No global/all-device logout or back-channel notification guarantee is delivered in this local version.
- E-Library remains planned/design-only and is not registered or implemented here.
