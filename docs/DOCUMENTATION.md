# Documentation descriptor

`DocumentationDescriptor` is an optional publication record. It names one `ServiceId`, a relative OpenAPI JSON path, the API version, the OpenAPI version, and a visibility of `workload` or `public`. Public visibility is present only when the publisher sets it. Visibility does not authorize retrieval.

The OpenAPI body stays on the service. Organization, instance URL, keys, and credentials stay in the verified context that already carries them. One `DocumentationDescriptorSet` holds at most one descriptor per service id. The caller builds that set inside one organization scope. The set does not copy the organization id. An empty list is valid. A non-list, a null, a scalar, or any other object is rejected when the set is constructed. `openapi_version` is at most 64 bytes.

`FederatedDocument` is a non-empty collection of separate `ServiceDocument` values. It rejects an empty list. An empty authorized catalog is a later catalog requirement. This package does not change that constructor.

`DocumentationFederation` assembles those separate documents. It does not merge paths or security declarations.

## Later registry attachment

Not implemented. `RegistryWriter::registerService` stays as it is. A later package can add a new interface rather than a new method on `RegistryWriter`, so current registry implementations keep compiling:

```text
registerDocumentation(SignedDocument descriptor) -> Revision
removeDocumentation(ServiceId serviceId, Signature authorization) -> Revision
```

The signed payload would be the descriptor JSON from `WIRE.md`. No OpenAPI body would be stored. Sync would replicate the record only after a registry stores it. Until that interface exists, discovery of a descriptor is local configuration or an in-process `DocumentationDescriptor`.
