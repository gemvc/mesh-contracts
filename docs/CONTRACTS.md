# Contract responsibilities

Interfaces throw the exceptions named below. They do not return `false` for policy failures. Value objects throw `InvalidContractException` from the constructor.

Effective node capabilities are `CapabilitySet::effective($installed, $enabled, $authorized)`. A capability missing from any of the three lists is absent. Configuration alone never grants it.

## Identity and membership

| Interface | Responsibility | Consumers | Future implementation | Failure | Security |
|---|---|---|---|---|---|
| `Enrollment` | Issue or renew a membership after proof of possession. Returns `EnrollmentResult` | Joining node | Operator signer, later SPIRE | `MembershipRejected` | Private key is not a parameter. The result is not verification |
| `RevocationLog` | Append one signed revocation | Registry capability | Registry module | `MembershipRejected` | Duplicate serials are refused by the implementation |
| `Signer` | Detached signature with a local key | Publishers | OpenSSL or JWS adapter | `MembershipRejected` | Key material stays in the adapter |
| `SignatureVerifier` | Check a `SignedDocument` against a `TrustAnchor` | Every member | Same algorithm family, verify only | `MembershipRejected` | Public anchor only |
| `TrustPolicy` | Map credential, trusted issuer anchor, time, and a `RevocationObservation` to `MembershipState` | Every member | Policy object, no I/O | `StaleRevocation`, `RevocationUnavailable`, or `UnrelatedRevocation` fail closed | The anchor is a configured issuer. `publicKeyId` is not the issuer. An unrelated record is not revocation and not verified absence |
| `UserAuthenticator` | `UnverifiedMaterial` to `VerifiedUserContext` | Aggregator and business capabilities | Adapter over GEMVC JWT or another issuer | `AuthenticationFailed` | Cannot return a context for bad material |
| `WorkloadAuthenticator` | `UnverifiedMaterial` plus `WorkloadAuthenticationContext` to `VerifiedWorkloadContext` | Peers | Membership JWS (RS256 in `gemvc/mesh-identity` 0.1.2). HMAC Fast Internal Trust is deferred. Family HMAC is not a mesh authenticator | `AuthenticationFailed` | Expected network, audience, destination, time, and optional request binding come from local policy. Headers are not identity |
| `PermissionEvaluator` | Verified subject plus `AuthorizationPolicy` to Allow or Deny | Aggregator and business capabilities | One evaluator | May throw `AuthorizationDenied` | Resource ownership is outside this method |
| `ReplayGuard` | Accept a nonce once | Enrollment and workload auth | Local nonce store | `ReplayRejectedException` | Window length is an implementation property |

`EnrollmentResult` holds the `MembershipCredential` and the `SignedDocument` for both enrollment and renewal. It is not proof of authenticity. The implementation must make the signed payload represent that credential. Consumers verify the document with their trusted issuer before trusting it. The credential still does not prove possession of the member private key. Version 0.3.0 changed only those two return types. The membership wire format is unchanged. Version 0.4.0 did not change enrollment return types.

`RevocationObservation` distinguishes verified absence, an effective revocation, stale revocation information, and unavailable or unverified revocation information. `freshUntil` is required for the first three and absent for the last. `TrustPolicy` does not fetch that observation.

`RevocationRecord::appliesTo()` is true only when the subject is this credential id, this instance id, or this service id. An effective observation whose record does not apply is `UnrelatedRevocation`. It does not revoke the credential and it is not verified absence. A stale observation stays stale even if a record is attached. The record has no network id.

`WorkloadAuthenticationContext` is the expected network, audience, destination service, current time, and an optional request binding. The authenticator must match those values and must not accept identity from caller-supplied headers. `UserAuthenticator` remains a separate interface.

`DelegatedUserContext` is a pair of already verified objects. There is no constructor from headers.

`AuthorizationPolicy` refuses a non-public requirement with an empty permission list, and refuses `*`.

User delegation (0.4.1 additive, see [DELEGATION.md](DELEGATION.md)): `DelegatorGrant` is issuer-signed authority, not a `NodeCapability`. `UserDelegationClaims` carries identity **roles** separately from permission **scope**. `VerifiedUserContext` is unchanged. Grant revocation uses `GrantRevocationObservation`; it is not membership `ChangeKind::Revoke`. `DelegationBinding` Profile W is domain `http` (mesh-http 0.2.0 field list). Profile D is domain `http-delegation`. Implementations of `DelegatorGrantVerifier`, `UserDelegationIssuer`, and `UserDelegationVerifier` belong in mesh-identity.

## Registry, discovery, routing

| Interface | Responsibility | Consumers | Future implementation | Failure |
|---|---|---|---|---|
| `RegistryReader` | Verified `ServiceView` or a still-signed `RegistrySnapshot` | Discovery, aggregator | File, Consul, etcd, Kubernetes | `NoSuitableInstanceException` for an unknown service |
| `RegistryWriter` | Signed register, renew, and remove | Registry capability | One storage engine | `MembershipRejected`. A lower revision must not win |
| `ServiceResolver` | Pick an instance and a published endpoint from local verified data | Invoker, aggregator | Cache filled by sync | `NoSuitableInstanceException` |
| `RouteResolver` | Map `/{service}/{api}/{method}` to a `RoutingDecision` | Aggregator capability | Aggregator module | `RouteNotRegisteredException`, `AuthorizationDenied` |
| `SynchronousInvoker` | One HTTP attempt | Business and aggregator capabilities | HTTP adapter | `TransportException` only when no HTTP response exists |

`InvocationResponse` represents status 100–599, including 400, 401, 403, 404, 422, and 500. Those are not transport failures.

`RoutingDecision` contains a `ResolvedTarget`. It has no caller-supplied URL.

`ServiceResolver` is specified as a local read. An implementation that calls a remote registry on every invoke is not following the contract.

## Messaging, events, sync, health, documents

| Interface | Responsibility | Consumers | Future implementation | Notes |
|---|---|---|---|---|
| `MessagePublisher` | Accept a command | Message-publish capability | RabbitMQ or another queue | Receipt is acceptance, not business completion |
| `MessageHandler` | Return acknowledge, retry, or reject | Message-consume capability | Same adapter | Acknowledge after the business commit |
| `EventPublisher` | Append a fact | Event-publish capability | Kafka or another log | Not a `MessagePublisher` |
| `EventHandler` | Accept one fact | Event-consume capability | Log consumer | At-least-once unless the adapter documents more |
| `EventCursor` | Read, commit, and seek progress | Event-consume capability | Log consumer | `seek` is replay. It does not promise exactly-once effects |
| `RegistrySynchronizer` | Classify a signed change or snapshot | Synchronization capability | File reload or a watch | `SyncDisposition` is local. No quorum |
| `HealthObserver` | Store this node's observations | Any node | In-process map | Other nodes may disagree |
| `InstanceSelector` | Choose one ready, unexpired instance | Discovery | Small policy object | `NoSuitableInstanceException` |
| `DocumentationSource` | One service OpenAPI document | Documentation capability | Adapter over `gemvc/documentation` | Explicit publication scope only |
| `DocumentationFederation` | Collect verified documents without merging them | Documentation capability | Aggregator or any node with the capability | Input must already be verified. An empty list is rejected |
| `SchemaSource` | Load one schema document by reference | Documentation and generators | Same | The reference is unparsed. JSON Schema and OpenAPI apply when the document media type says so |
| `ClientArtifactSource` | Metadata for a generated client | Documentation capability | Later generator package | Does not return source code |

`DeliveryGuarantee` is `at_most_once` or `at_least_once`. There is no exactly-once business value.

## Lifecycle

`NodeLifecycle` names Joining, Active, Draining, and Left. No interface drives transitions, because a lifecycle worker would be infrastructure.

A node with an empty endpoint list is valid (`ServiceDefinition`). It can still be a registry or aggregator when those capabilities are effective.

## Compatibility

`SignedDocument.schemaVersion` is 1. Unknown envelope versions fail construction. Membership payload version is the separate integer `membership_version`. Version 2 adds `issuer_key_id`. The 0.1.0 membership object is rejected rather than mapped onto version 2. Manifest version 2 replaces the single HTTP endpoint list with HTTP, message, and event lists. Application payload bytes are no longer required to be JSON.

PHP value objects are not the wire format. The wire format is JSON described in `WIRE.md`.
