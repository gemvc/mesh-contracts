# gemvc/mesh-contracts

Framework-agnostic contracts for GEMVC Mesh. PHP `>= 8.2`. No production Composer dependencies.

A mesh node is any process whose effective capabilities are the intersection of installed modules, enabled configuration, and authorized membership. An aggregator is one capability. It is not required for service-to-service calls.

Current release is **0.4.0**. Application bytes live in `ApplicationPayload`. Manifest version 2 splits HTTP, message, and event endpoints. `CanonicalBinding` and `PayloadStatement` are specified here. Membership signing and the workload claim set are unchanged from 0.3.0.

0.3.0 changed `Enrollment::enroll()` and `Enrollment::renew()` to return `EnrollmentResult`. That result is a data container. It does not verify the signature. Holding the credential does not prove the member possesses the private key.

RS256 identity is implemented by `gemvc/mesh-identity` 0.1.2. The wire format is not production-qualified until two implementations interoperate. There is no mesh HTTP transport in this package.

This package contains interfaces, value objects, enums, exceptions, one attribute, and wire-format notes. It does not open sockets, sign data, or store a registry.

| Document | Contents |
|---|---|
| [docs/CONTRACTS.md](docs/CONTRACTS.md) | Responsibility, consumers, failure behavior |
| [docs/WIRE.md](docs/WIRE.md) | Field-level interoperability, including provisional choices |
| [docs/IMPLEMENTATIONS.md](docs/IMPLEMENTATIONS.md) | Implemented vs specified vs does-not-exist |
| [docs/REUSE.md](docs/REUSE.md) | Why existing GEMVC contracts were not duplicated or required |

Validation: `composer test` and `composer phpstan`.
