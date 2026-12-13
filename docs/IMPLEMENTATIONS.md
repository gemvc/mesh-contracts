# Implementation status

`gemvc/library` does not depend on this package. Family HMAC (`ServiceCall` / `InternalTrust`) is not a mesh authenticator.

| Status | What |
|---|---|
| **Implemented** | This package (contracts). `gemvc/mesh-identity` 0.1.2 implements RS256 `Enrollment`, `Signer`, `SignatureVerifier`, `TrustPolicy`, `WorkloadAuthenticator`, and process-local `ReplayGuard`. |
| **Specified, not built** | HTTP response authentication in `docs/WIRE.md`. `CanonicalBinding` version 2 field lists for adapters. Publication-time authorization evidence. HTTP Profile D adapter belongs in mesh-http. User-delegation grant/statement issue and verify belong in unpublished mesh-identity 0.1.3 against this 0.4.1 candidate. |
| **Proposed — Deferred** | Fast Internal Trust HMAC-SHA256 in mesh-identity `docs/adr/ADR-FAST-INTERNAL-TRUST.md`. HMAC is not implemented. |
| **Does not exist** | `mesh-http`, `mesh-registry`, `mesh-aggregator`, `mesh-sync`, `mesh-rabbitmq`, `mesh-kafka`, distributed replay storage, streaming. |

| Contract | Owner today | Must not implement it |
|---|---|---|
| `CapabilitySet`, identities, policies, envelopes, `ApplicationPayload`, manifest v2 | This package | Any I/O module |
| `Enrollment`, `Signer`, `SignatureVerifier`, `TrustPolicy`, `WorkloadAuthenticator`, `ReplayGuard` | `gemvc/mesh-identity` 0.1.2 (RS256) | `gemvc/library` |
| `UserAuthenticator`, `PermissionEvaluator` | Not implemented. A later aggregator or business adapter may call existing GEMVC JWT when the node is a GEMVC app | A new token format inside the library |
| `RegistryReader`, `RegistryWriter`, `RegistrySynchronizer` | Not implemented | A consensus implementation |
| `ServiceResolver`, `InstanceSelector`, `HealthObserver` | Not implemented | A per-request remote registry read |
| `RouteResolver` (mesh) | Not implemented | `Gemvc\Core\RouteResolver`, which stays `/api/{Service}/{method}` |
| `SynchronousInvoker` | Not implemented. A later HTTP module may use `gemvc/http-client` | `ServiceCall` (family HMAC) |
| `MessagePublisher`, `MessageHandler` | Not implemented | The HTTP invoker |
| `EventPublisher`, `EventHandler`, `EventCursor` | Not implemented | The command handler |
| `DocumentationSource`, `SchemaSource` | Contracts only; a later docs module may use `gemvc/documentation` | The deprecated in-library `ApiDocGenerator` |

A node installs only the rows it uses. Effective capabilities still require authorization in the membership, not only the installed package.
