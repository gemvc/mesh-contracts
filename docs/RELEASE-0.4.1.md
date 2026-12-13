# mesh-contracts 0.4.1 (candidate, unpublished)

Additive user-delegation DTOs and interfaces. No changes to existing constructors, interfaces, or enums outside the 0.4.1 delegation types. Profile W CanonicalBinding domain `http` is unchanged. Compatible with mesh-identity 0.1.2, mesh-http 0.2.0, mesh-registry 0.1.0, mesh-sync 0.1.0 via Composer `^0.4`.

Focused 6C.2 corrections: statement `bnd` and `DelegationVerificationContext` require Profile W (base request). Profile D is the workload-proof binding only. Identical role and permission strings are allowed as distinct fields.

See [DELEGATION.md](DELEGATION.md). Identity and HTTP implementations are not in this package.
