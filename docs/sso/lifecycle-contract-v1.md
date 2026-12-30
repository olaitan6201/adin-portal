# E-Portal OIDC Provider Lifecycle Contract

**Contract version:** `1.0.0`
**Published:** 2026-12-30
**Status:** Local reference implementation and conformance evidence for EP-06. Institutional approval of D06/D07 timing and logout policy remains separate; cross-client delivery is verified at M-03/M-04.
**Scope:** Student provider-session and logout lifecycle used by Adin LMS and the planned Adin E-Library. Staff and applicant portal flows remain outside this student lifecycle.

## 1. Timing and session policy

| Item | Local reference default | Configuration | Enforcement |
|---|---|---|---|
| Student portal idle limit | 30 minutes | `SSO_STUDENT_IDLE_MINUTES` | Protected student requests and OIDC authorization; idle expiry ends the portal session |
| Student portal absolute limit | 8 hours | `SSO_STUDENT_ABSOLUTE_MINUTES` | Protected student requests and OIDC authorization; absolute expiry ends the portal session |
| Maximum authentication age | 15 minutes | `SSO_AUTH_MAX_AGE_MINUTES` | Applied to OIDC authorization transactions; older authentication requires fresh student authentication |
| OIDC login transaction | 5 minutes | Provider package/`AuthorizationTransactions` | Pending attempts expire and cannot issue codes |
| OIDC authorization code | 10 minutes maximum locally; client redemption remains single-use with PKCE | `PortalAuthorizationServer` | Replay, PKCE mismatch and revoked-session redemption are rejected |

The local values are configurable reference timings for component verification. They do not replace institutional D06 approval. A client-supplied `max_age` is honored when shorter than the central maximum. Idle activity is extended only by foreground requests handled under the student lifecycle; no background/heartbeat endpoint extends a session. All state is server-side in the shared Laravel session store; no student session remains valid from a cookie alone.

## 2. Session subject and state correlation

- The provider's external subject remains the opaque `adin-u-<64 hex>` value derived from the E-Portal user primary key as defined in `integration-contract-v1.md`.
- Portal student session metadata correlates the authenticated portal user with the provider freshness transaction's `auth_time` and generation. Identity or authentication changes invalidate the pending transaction.
- `StudentSessionLifecycle` records authentication on portal login and clears metadata on logout. Staff and applicant accounts do not receive student lifecycle metadata or student expiry enforcement.
- Local session cookie settings remain host-scoped (no parent-domain sharing), HttpOnly, SameSite=Lax, with Secure required for non-local HTTPS deployments and CSRF/origin protection retained on portal state-changing actions.

## 3. Security-event and eligibility scope

- `StudentSessionRevocationService::revoke(user)` records a server-side `users.sso_sessions_revoked_at` security boundary for the student. Supported security events are credential reset, account compromise, identity reassignment and administrative force sign-out. Any session or pending transaction authenticated at or before that boundary is revoked.
- Revocation terminates an existing portal student session on its next protected request, invalidates pending authorization attempts, denies code redemption and UserInfo for tokens issued at or before the boundary, and leaves staff sessions and applicant flows unchanged.
- Reinstatement after revocation or eligibility restoration requires fresh student authentication. Old portal sessions, tokens, codes and pending authorization attempts are not resurrected.
- Student eligibility is rechecked from the authoritative portal records on protected portal student requests (denied or unavailable outcomes fail closed) and at OIDC authorization, consent/resume, token redemption and UserInfo. Ineligible or suspended students cannot create a new client session. Provider evaluation is immediate; client-side propagation timing is a client/M-03/M-04 responsibility.

## 4. Logout, notification and recovery expectations

- `GET/POST /oauth/logout` and `POST /oauth/logout/confirm` end the current portal student browser session using the provider package's validated `id_token_hint`/`client_id` confirmation flow. Post-logout redirect destinations remain unregistered (`[]`) in this local contract; successful logout returns to `/`.
- Provider logout emits `OidcLogoutInitiated` with the portal user identifier and intended `client_id` where one was supplied or derived from a verified hint. This is the supported correlation hook for notification/audit integration.
- **Bounded fallback:** this implementation does not provide back-channel logout delivery, all-device sign-out, or guaranteed cross-client session termination. A portal logout ends the current portal browser session only and does not set a global revocation marker. LMS and E-Library must enforce their own idle/absolute limits, local logout and reauthentication; cross-client logout propagation and delivery recovery remain M-03/M-04 verification work. No unsupported global/all-device guarantee is claimed.
- Logout is idempotent for the student's browser session: once the portal session is ended, replaying an old pending consent credential with the previous browser cookie fails with a rejected transaction, while a fresh authentication can establish a new session. Expired or mismatched logout hints show confirmation or redirect to `/` without silently ending another user's session.
- Staff sessions are not terminated or modified by student logout, student revocation or student eligibility enforcement.

## 5. Reference-client results and limitations

Automated local reference tests cover: portal login metadata, idle and absolute expiry, maximum authentication age reauthentication, security-event revocation of portal sessions/tokens/codes/pending attempts, eligibility suspension and reinstatement, pending-attempt invalidation after logout, `id_token_hint` logout correlation and staff isolation. Reference evidence is recorded in the portal PHPUnit suite (`tests/Feature/Sso/ProviderLifecycleReferenceTest.php`).

Limitations recorded for receiving teams:

- D06/D07 institutional values, all-device logout policy, notification delivery mechanism and cross-client propagation limits require owner approval; local defaults are not a production policy decision.
- No global/all-device logout or back-channel notification guarantee is delivered in this local version.
- E-Library remains planned/design-only and is not registered or implemented here.
