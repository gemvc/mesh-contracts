# User delegation contracts (0.4.1 candidate)

Design-only implementation in this package: immutable DTOs and interfaces. No cryptography, HTTP, filesystem, or GEMVC library dependency.

Full architecture: GEMVC `docs/mesh/USER-IDENTITY-DELEGATION-DESIGN.md`.

## Threat model (contracts)

- An ordinary workload JWS is not a user.
- A member-signed delegation statement is not a user without an **issuer-signed** Delegator Grant that names that member.
- A compromised authorized delegator can assert user ids within its grant (issuers, destinations, operations, permissions, tenant cap) until grant or membership revoke and statement TTL. Grants limit blast radius; they do not prove the external user authenticated at the destination.
- Destination **resource ownership** remains mandatory. `PermissionEvaluator` does not decide invoice-level access.
- Signed grants and statements provide authenticity and integrity, **not** confidentiality. Delegated hops require HTTPS in `DelegationAuthorityPolicy` (default true).

## Roles vs permissions

`VerifiedUserContext::$roles` remain identity roles from `UserAuthenticator`. They must not be filled with statement scopes. Delegated Mesh permissions live on `UserDelegationClaims::$scope` and `VerifiedUserDelegation::$permissions`. Ingress maps roles to permissions only through an explicit `RolePermissionMap` (no `*`).

## Tenant

`TenantRestriction::none()` (wire `max_tenant: null`) **forbids** a tenant claim on statements. It does not authorize every tenant. `TenantRestriction::exact()` requires an equal statement tenant. Resource ownership is still an application check.

## Grant revocation

`GrantRevocationObservationKind`: `absent` (verified not revoked), `effective`, `stale`, `unavailable`, `unverified`. Stale, unavailable, unverified, and effective fail closed.

Do **not** use Mesh Sync `ChangeKind::Revoke` (membership) for grants. First identity implementation should provision grant/revoke files. This package does not distribute grants.

## Binding

Profile W: `CanonicalBinding::digest('http', $fields)` — same ordered fields as mesh-http 0.2.0 `HttpRequestBinding` (8 fixed fields; each query pair adds two). `DelegationBinding::profileW()` does not reinterpret HTTP.

Profile D: domain `http-delegation`, same nine fields, then SHA-256 of grant `canonicalJson()`, then SHA-256 of statement `canonicalJson()`. No fallback to Profile W. Partial delegation material is an adapter failure, not a Profile W hop.

## GEMVC JWT audience

Library `JWTToken` access tokens have **no `aud`**. `UserAuthenticationPolicy` rejects missing audience unless `allowMissingAudience` is explicit (legacy). A valid signature is not sufficient.

## Wire

Grant and grant-revoke are detached `SignedDocument` payloads (`DelegatorGrant::canonicalJson()`, `DelegatorGrantRevoke::canonicalJson()`). Statements are compact JWS whose payload is `UserDelegationClaims::canonicalJson()`. Signing is mesh-identity.

Empty destination or operation allowlists authorize no hop.
