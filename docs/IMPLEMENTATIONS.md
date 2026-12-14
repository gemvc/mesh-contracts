# Implementation status

`gemvc/library` does not depend on this package. Family HMAC (`ServiceCall` / `InternalTrust`) is not a mesh authenticator.

Checked against source on 2026-12-14. Published versions: contracts `0.4.1`, identity `0.1.3`, http `0.2.1`, registry `0.1.0`, sync `0.1.0`, aggregator `0.1.0`, `mesh-auth-gemvc` `0.1.0`. A published class is not a Mesh runtime qualification. Mesh remains Technical Preview. Library support for OpenSwoole or FrankenPHP is not Mesh qualification. Docker lab timing is not production capacity.

| Status | What |
|---|---|
| **Implemented and published** | This package (contracts), including `CanonicalBinding` version 2 (`Gemvc\Mesh\Contracts\Security\CanonicalBinding`). Identity 0.1.3 implements the RS256 classes named below, including process-local replay and delegation issue, verify, and grant revocation. HTTP 0.2.1 implements `SynchronousInvoker`, `PermissionEvaluator`, `InstanceSelector`, and the response classes `HttpResponseAuthenticator` and `HttpResponseVerifier`. Registry 0.1.0 implements `RegistryReader` and `RegistryWriter`. Sync 0.1.0 implements `RegistrySynchronizer`. Aggregator 0.1.0 implements mesh `RouteResolver`. `mesh-auth-gemvc` 0.1.0 implements `UserAuthenticator`. |
| **Partial** | `ServiceResolver` has no production class. `Gemvc\Mesh\Http\Routing\StaticServiceResolver` implements `LogicalRouteResolver`, not `ServiceResolver`. `Gemvc\Mesh\Http\Tests\Support\ViewBackedResolver` is a test double. `ReplayGuard` is process-local only. |
| **Contract only** | `HealthObserver`. `DocumentationSource`, `DocumentationFederation`, `SchemaSource`, `ClientArtifactSource`. `DocumentationDescriptor` is an optional publication record, not a stored registry document. `gemvc/documentation` generates OpenAPI and Postman and does not implement these interfaces. |
| **Specified, not implemented** | `MessagePublisher`, `MessageHandler`, `EventPublisher`, `EventHandler`, `EventCursor`. Distributed replay storage. Streaming. Publication-time authorization evidence (`docs/WIRE.md`: a current membership check does not prove the producer was authorized when the document was published; trusted publication-time evidence is a later design and is not in this package). |
| **Deferred** | Fast Internal Trust HMAC-SHA256 (`docs/adr/ADR-FAST-INTERNAL-TRUST.md` in mesh-identity). That HMAC is not implemented and is not Family HMAC. |
| **Does not exist** | `mesh-rabbitmq`, `mesh-kafka`. |

| Contract | Owner today | Implementing class | Published version | Limit |
|---|---|---|---|---|
| `CapabilitySet`, identities, policies, envelopes, `ApplicationPayload`, manifest v2, `CanonicalBinding` | This package | contract types; `CanonicalBinding::digest` | contracts 0.4.1 | Not an I/O module |
| `Enrollment` | mesh-identity | `Rs256Enrollment` | 0.1.3 | RS256 |
| `Signer` | mesh-identity | `Rs256Signer` | 0.1.3 | RS256 |
| `SignatureVerifier` | mesh-identity | `Rs256SignatureVerifier` | 0.1.3 | RS256 |
| `TrustPolicy` | mesh-identity | `MembershipTrustPolicy` | 0.1.3 | Membership, not Family HMAC |
| `WorkloadAuthenticator` | mesh-identity | `Rs256WorkloadAuthenticator` | 0.1.3 | RS256 workload proof |
| `ReplayGuard` | mesh-identity | `InMemoryReplayGuard` | 0.1.3 | One PHP process. Not distributed |
| `UserAuthenticator` | mesh-auth-gemvc | `GemvcJwtUserAuthenticator` | 0.1.0 | One GEMVC JWT adapter. Not proof it is the only legal adapter |
| `PermissionEvaluator` | mesh-http | `WorkloadPermissionEvaluator`, `MeshCallPermissionEvaluator` | 0.2.1 | Not Family HMAC |
| `RegistryReader`, `RegistryWriter` | mesh-registry | `LocalRegistry`, `HttpRegistryClient` | 0.1.0 | Not a required central master |
| `RegistrySynchronizer` | mesh-sync | `SyncNode` | 0.1.0 | Not a consensus protocol |
| `ServiceResolver` | contract only | test double `ViewBackedResolver` only | http 0.2.1 tests | Production resolver implements `LogicalRouteResolver` |
| `InstanceSelector` | mesh-http and mesh-registry | `FirstReadyInstanceSelector`, `ObservedInstanceSelector` | http 0.2.1, registry 0.1.0 | Not a remote read on every call |
| `HealthObserver` | contract only | none | contracts 0.4.1 | Not library process health |
| `RouteResolver` (mesh) | mesh-aggregator | `AggregatorRouteResolver` | 0.1.0 | Does not replace `Gemvc\Core\RouteResolver` or `/api/{Service}/{method}` |
| `SynchronousInvoker` | mesh-http | `HttpSynchronousInvoker` | 0.2.1 | Not `ServiceCall` |
| `MessagePublisher`, `MessageHandler` | not implemented | none | — | Not the HTTP invoker |
| `EventPublisher`, `EventHandler`, `EventCursor` | not implemented | none | — | Not the command handler |
| `DocumentationSource`, `DocumentationFederation`, `SchemaSource`, `ClientArtifactSource` | contract only | none | contracts 0.4.1 | Do not claim `gemvc/documentation` implements them |
| Publication-time authorization evidence | specified, not implemented | none | — | See `docs/WIRE.md`. Current trust inputs are not that proof |

A node installs only the rows it uses. Effective capabilities still require authorization in the membership, not only the installed package.

The in-library `ApiDocGenerator` still exists and is deprecated since library 5.20.0. It is not a Mesh documentation implementation. HTTP response classes in mesh-http 0.2.1 authenticate the response that was received. They do not add publication-time authorization evidence.
