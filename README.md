# gemvc/mesh-contracts

Framework-agnostic contracts for GEMVC Mesh. PHP `>= 8.2`. No production Composer dependencies.

A mesh node is any process whose effective capabilities are the intersection of installed modules, enabled configuration, and authorized membership. An aggregator is one capability. It is not required for service-to-service calls.

Version 0.3.0 is a breaking change from 0.2.0: `Enrollment::enroll()` and `Enrollment::renew()` return `EnrollmentResult` instead of `MembershipCredential`. The result contains the credential and the detached signed document. `EnrollmentResult` is a data container. It does not verify the signature. Implementations must make the signed payload the canonical form of the returned credential. Consumers must verify that document before trusting it. Holding the credential does not prove the member possesses the private key.

Version 0.4.0 carries application bytes in `ApplicationPayload` for invocations, messages, and events. Manifest version 2 splits HTTP, message, and event endpoints. Membership signing and the workload claim set are unchanged. The wire format is not production-qualified until two implementations interoperate.

This package contains interfaces, value objects, enums, exceptions, one attribute, and wire-format notes. It does not open sockets, sign data, or store a registry.

| Document | Contents |
|---|---|
| [docs/CONTRACTS.md](docs/CONTRACTS.md) | Responsibility, consumers, failure behavior |
| [docs/WIRE.md](docs/WIRE.md) | Field-level interoperability, including provisional choices |
| [docs/IMPLEMENTATIONS.md](docs/IMPLEMENTATIONS.md) | Which future package implements each contract |
| [docs/REUSE.md](docs/REUSE.md) | Why existing GEMVC contracts were not duplicated or required |

Validation: `composer test` and `composer phpstan`.
