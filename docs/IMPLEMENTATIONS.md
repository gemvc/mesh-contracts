# Future implementation mapping

No package in this table exists yet. `gemvc/library` does not depend on this package.

| Contract | Module that should implement it | Must not implement it |
|---|---|---|
| `CapabilitySet`, identities, policies, envelopes | This package only | Any I/O module |
| `Enrollment`, `Signer`, `SignatureVerifier`, `TrustPolicy`, `WorkloadAuthenticator`, `ReplayGuard` | A later identity module | `gemvc/library` |
| `UserAuthenticator`, `PermissionEvaluator` | Aggregator or business adapter, calling existing GEMVC JWT when the node is a GEMVC app | A new token format inside the library |
| `RegistryReader`, `RegistryWriter`, `RegistrySynchronizer` | Registry module. First storage can be a signed file. Later Consul, etcd, or Kubernetes | A consensus implementation |
| `ServiceResolver`, `InstanceSelector`, `HealthObserver` | Discovery module using a local cache | A per-request remote registry read |
| `RouteResolver` | Aggregator capability module | `Gemvc\Core\RouteResolver`, which stays `/api/{Service}/{method}` |
| `SynchronousInvoker` | HTTP module over `gemvc/http-client` | `ServiceCall` (leave it for family HMAC) |
| `MessagePublisher`, `MessageHandler` | RabbitMQ module, or another queue | The HTTP invoker |
| `EventPublisher`, `EventHandler`, `EventCursor` | Kafka module, or another log | The command handler |
| `DocumentationSource`, `SchemaSource` | Docs module over `gemvc/documentation` | The deprecated in-library `ApiDocGenerator` |
| `DocumentationFederation`, `ClientArtifactSource` | Docs module | Remote `eval` of generated text |

A node installs only the rows it uses. Effective capabilities still require authorization in the membership, not only the installed package.
