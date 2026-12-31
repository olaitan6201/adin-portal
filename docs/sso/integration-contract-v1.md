# E-Portal OIDC Provider Integration Contract

**Contract version:** `1.0.0`
**Published:** 2026-12-30
**Status:** Local conformance baseline for receiving-lead review and G1 readiness. Independent review and G1 acceptance are tracked separately.
**Scope:** Student-only OpenID Connect authorization-code sign-in for Adin LMS and the planned Adin E-Library. E-Portal remains the authoritative student identity, eligibility and profile source. E-Library remains design-only in this contract.

## 1. Provider and endpoints

| Item | Local value |
|---|---|
| Issuer | `http://localhost:8001` |
| Discovery | `http://localhost:8001/.well-known/openid-configuration` |
| JWKS | `http://localhost:8001/.well-known/jwks.json` |
| Authorization endpoint | `http://localhost:8001/oauth/authorize` |
| Token endpoint | `http://localhost:8001/oauth/token` |
| UserInfo endpoint | `http://localhost:8001/oauth/userinfo` |
| Logout endpoint (planned lifecycle component) | `http://localhost:8001/oauth/logout` |
| Introspection endpoint | `http://localhost:8001/oauth/introspect` |
| Revocation endpoint | `http://localhost:8001/oauth/revoke` |

Production issuer and callback references are inactive design templates in `config/sso-clients.php`, not approved registrations. M-05 covers authorized inactive deployment only. Pilot activation requires subsequent G4 approval and separate written production change authorization.

Supported protocol profile: `response_types_supported = ["code"]`, `grant_types_supported = ["authorization_code"]`, `scopes_supported = ["openid"]`, `id_token_signing_alg_values_supported = ["RS256"]`, `code_challenge_methods_supported = ["S256"]`, `token_endpoint_auth_methods_supported = ["client_secret_basic", "client_secret_post"]`, `subject_types_supported = ["public"]`.

## 2. Client registration references

| Client | Environment state | Exact redirect URI | Grants | Scopes | Credential handling |
|---|---|---|---|---|---|
| Adin LMS | Local confidential client registered through `sso:client:local lms` | `http://localhost:8000/integrations/oidc/callback` | `authorization_code` | `openid` | One provider-hashed secret; plaintext only in gitignored local application environment |
| Adin E-Library | Planned only; not registered in the local portal database | None until E-Library is developed and approved | `authorization_code` template | `openid` template | None generated |
| Production LMS | Inactive reference template | `https://lms.adin-ou.edu.ng/integrations/oidc/callback` | Planned `authorization_code` | Planned `openid` | No client ID or secret generated |
| Production E-Library | Inactive reference template | None pending approved E-Library URL | Planned `authorization_code` | Planned `openid` | No client ID or secret generated |

Registration rules: confidential client authentication is required; redirect URIs are exact absolute URIs with no wildcards, host-only matching, fragments or userinfo; local HTTP is accepted only for loopback hosts; each client has a distinct client ID, hashed secret and redirect URI; shared redirect URIs between clients are rejected; browser authorization redirects contain only `code` and `state`. At most one active registration is allowed per client key in the local registrar. Provider signing private keys remain provider-owned and are never shared with clients. Client secrets and private keys are excluded from this contract and from evidence.

## 3. Subject and allowed claims

The external identity is the pair `(issuer, sub)`. For this contract version the subject is a stable opaque public identifier:

- Format: `adin-u-<64 lowercase hexadecimal characters>` derived by the provider as `sha256("adin-portal-user:" + portal user id)`.
- Correspondence: the provider computes it from the immutable E-Portal user primary key. Clients must not parse the subject format or infer a student ID from it. Identity resolution must use the validated assertion and the provider-approved mapping path; browser-supplied identifiers are never trusted.
- Stability: independent of email, name, matriculation number, account display changes and issuer path formatting. Subject strategy changes require a controlled migration before rollout.

The ID token contains exactly these claims and no profile claims. All three timestamps are integer Unix seconds:

| Claim | Meaning |
|---|---|
| `iss` | Configured canonical issuer |
| `sub` | Opaque subject described above |
| `aud` | A single string equal to the intended receiving client ID on the wire. Some JWT libraries normalize it to a one-element list. |
| `nonce` | Exact nonce supplied by the client for this transaction |
| `auth_time` | Provider authentication timestamp |
| `iat` | Token issue time |
| `exp` | Token expiry time |

The token response has `token_type: Bearer`, `access_token`, `id_token` and `expires_in`; it never contains a `refresh_token`. The `openid` scope authorizes only `sub` in UserInfo. `offline_access`, refresh-token grants and client-credentials grants are rejected. Access and ID tokens are not returned in the browser authorization redirect.

## 4. Authoritative identity and eligibility source

E-Portal is authoritative for authentication, admissions, clearance, matriculation, student profile, programme and official course registration. Student eligibility is evaluated by the provider's read-only server-side service over the existing portal connection using parameterized, bounded (`LIMIT 2`) reads. No public student lookup API or shared database grant is part of this contract.

Eligibility is granted only when all facts agree:

| Source fact | Eligible condition | Denial category when not met |
|---|---|---|
| `users.role` | `student` | Non-student account |
| `users.is_active` | Strictly active | Account inactive |
| `student_records` for user | Exactly one linked record | Profile missing or ambiguous |
| `student_records.application_id` → `applications.user_id` | Exists and matches the account | Profile inconsistent |
| `student_records.academic_status` | `provisional` or `active` | Profile inconsistent |
| `student_records.matric_number` | Issued and non-blank | Matriculation missing |
| `applications.status`, `applications.cleared_at`, `clearance_records.cleared_at` | Status is `cleared`/`enrolled` and both cleared timestamps are present and agreeing | Clearance incomplete or conflicting |

Eligibility is re-evaluated at authorization, consent/resume, token redemption and UserInfo. EP-08 also requires an enabled application, a matching client, an approved entry destination and current membership in an enabled cohort at each boundary. Rollout denial uses the same protocol errors as ineligibility. Neither the cohort nor the eligibility record is an identity claim. Authoritative source changes surface on the next evaluation; no eligibility cache is used. One-to-many course-registration rows do not establish eligibility. Unknown, missing or contradictory facts deny. Source/database failure returns a controlled temporary-unavailable outcome and fails closed.

## 5. Controlled error categories

| Condition | Provider result |
|---|---|
| Unregistered client or mismatched redirect URI | HTTP `401`, `invalid_client`, no code or token |
| Wrong client secret | HTTP `401`, `invalid_client` |
| Cross-client code redemption | HTTP `400`, `invalid_request`, no token |
| Invalid, expired, replayed or PKCE-mismatched code | HTTP `400`, `invalid_grant` or applicable OAuth code error, no access token |
| Unsupported grant or scope | `unsupported_grant_type` or `invalid_scope`, no access token |
| Non-student, inactive or otherwise ineligible student | Authorization redirect `error=access_denied` with original `state`; redemption `invalid_grant`; UserInfo `403 access_denied` |
| Eligibility source unavailable | Authorization redirect `error=temporarily_unavailable` with `state`; redemption/UserInfo HTTP `503 temporarily_unavailable`; no access token |
| Missing or invalid bearer token at UserInfo | HTTP `401` |
| User denies/cancels consent | Authorization denial ends transaction without code |
| Browser transaction mismatch, expired attempt or account change | Provider rejects the transaction; client must not create a session |

Clients must present a safe restart/error state, avoid automatic retry loops and never create a local session from a failed or uncertain exchange.

## 6. Planned lifecycle interfaces and limits (EP-06+)

`GET /oauth/logout` is advertised as `end_session_endpoint`. The following lifecycle behavior is planned for delivery in EP-06 and is not claimed as implemented by this contract baseline:

- RP-initiated logout with provider session termination and optional `id_token_hint`, `state` and exact registered `post_logout_redirect_uri` validation; post-logout redirect registration is currently empty.
- Pending sign-in invalidation on logout, suspension or eligibility loss so an abandoned attempt cannot revive a student session.
- Bounded eligibility-change handling and explicit reauthentication/authentication-age expectations configured under the approved central session policy.
- Delivery recovery or documented bounded fallback for client logout notification. No global/all-device logout guarantee is claimed unless verified and approved in EP-06; staff portal sessions remain outside student SSO lifecycle actions.
- Cross-client propagation and delivery verification remain M-03/M-04 work.

## 7. Synthetic fixtures and conformance evidence

Synthetic fixture definitions are recorded in `docs/sso/fixtures/synthetic-identity-fixtures.v1.json`. All identities are fictional (`Synthetic Student`, `example.test` mail domains, generated `SYN-MAT-*` values) and must not contain real student records.

Conformance evidence is produced by the portal PHPUnit suite:

- `tests/Feature/Sso/ProviderReferenceClientConformanceTest.php` — configured discovery/JWKS verification, authorization-code transaction, state/nonce checks, independent signature verification, intended-recipient audience, restricted data lookup and controlled failure.
- `tests/Feature/Sso/ProviderLibraryNegativeConformanceTest.php` — negative E-Library cases in the approved local environment without registering or implementing E-Library.
- Existing provider policy tests in `tests/Feature/Sso/` — registration policy, eligibility truth table, audience isolation, callback rejection, reauthentication and staff sign-in regression.

Evidence records sanitized results only; no raw tokens, authorization codes, client secrets, private keys or personal records are stored.

## 8. Compatibility assumptions

- Clients implement OIDC authorization-code flow with PKCE `S256`, exact redirect URI matching, confidential client authentication, strict issuer/audience/expiry/signature/nonce/state validation and single-use code handling.
- Clients refresh signing keys through the discovery/JWKS contract and reject assertions whose signature or claims cannot be verified.
- Clients rely only on `sub` plus approved authoritative correspondence for identity resolution; no email or matriculation-number matching, no automatic first-login provisioning without separate approval, and no duplicate local accounts.
- Client clocks must allow only bounded skew consistent with token lifetime. The installed provider uses the access token expiry for ID tokens (`OIDC_ACCESS_TOKEN_TTL`, local default 900 seconds); `OIDC_ID_TOKEN_TTL` does not enforce a separate lifetime in this version.
- Error bodies and redirects are parsed by category; internal details are not displayed to students.
- Local HTTP loopback endpoints are development-only; approved non-local deployments require HTTPS issuer/callbacks and M-05 production change controls.
