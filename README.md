# gemvc/mesh-contracts

Framework-agnostic contracts for GEMVC Mesh. PHP `>= 8.2`. No production Composer dependencies.

A mesh node is any process whose effective capabilities are the intersection of installed modules, enabled configuration, and authorized membership. An aggregator is one capability. It is not required for service-to-service calls.

Version 0.2.0 separates the member key id from the issuer key id. It remains a development foundation. Contracts may still change while the first adapters are written. The wire format is specified and is not production-qualified until two implementations interoperate.

This package contains interfaces, value objects, enums, exceptions, one attribute, and wire-format notes. It does not open sockets, sign data, or store a registry.

| Document | Contents |
|---|---|
| [docs/CONTRACTS.md](docs/CONTRACTS.md) | Responsibility, consumers, failure behavior |
| [docs/WIRE.md](docs/WIRE.md) | Field-level interoperability, including provisional choices |
| [docs/IMPLEMENTATIONS.md](docs/IMPLEMENTATIONS.md) | Which future package implements each contract |
| [docs/REUSE.md](docs/REUSE.md) | Why existing GEMVC contracts were not duplicated or required |

Validation: `composer test` and `composer phpstan`.
