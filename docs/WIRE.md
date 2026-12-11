# Wire format, schema version 1

JSON objects, UTF-8. Timestamps are ISO-8601 with a zero offset (`2026-12-11T18:00:00Z`). Identifiers match `[a-z0-9][a-z0-9._-]{0,127}`.

Signature boundary: the signed bytes are the canonical JSON payload. The signature is detached.

Detached signature representation for schema version 1 is the compact JWS form from RFC 7515: `BASE64URL(protected header)..BASE64URL(signature)`. The payload slot stays empty. The payload JSON is a separate field. `Signature.detachedJws` is that complete string. `Signature::encodedSignature()` is only the third segment. Raw signature bytes are the base64url decoding of that segment and are not stored on the DTO. A verifier decodes them. The header `alg` and `kid` must match the DTO fields. That match is structural, not cryptographic verification.

The algorithm id is a string, not an enum. RS256 is the algorithm the first implementation is expected to use. Ed25519 remains an open choice. This package implements neither.

This wire format is specified so two later adapters can target the same fields. It is not production-qualified until those adapters interoperate.

Private keys are not fields in any document below.

## Service definition

Required: `manifest_version` (1), `network_id`, `service_id`, `contract_version`, `revision` (integer ≥ 1), `not_before`, `not_after`, `transports` (non-empty, each `http`, `message`, or `event`), `endpoints` (possibly empty), `public_keys` (non-empty).

`public_keys[]`: `kid`, `alg`, `public` (public PEM or certificate text). Rejecting a PEM `PRIVATE KEY` label is a lexical check. It is not cryptographic validation. A future identity implementation must verify the actual public key or certificate. Private keys must never be published.

`endpoints[]`: `api_service`, `api_method`, `http_method`, `transport`, `path`, `auth` (`public`, `user`, `workload`, `user_and_workload`), `permissions` (required non-empty unless `auth` is `public`), `input_schema` (JSON Schema object), `output_schema`, `idempotent` (boolean).

A schema object in this version is a JSON object with either a non-empty string `$ref`, or a string `type` of `null`, `boolean`, `object`, `array`, `number`, `integer`, or `string`. A union `type` array is outside schema version 1. The DTO check is lexical. It is not a full JSON Schema validator.

Unknown `auth` or a non-public endpoint with no permissions is a reject.

## Instance record

Required: `service_id`, `instance_id`, `definition_revision`, `base_url`, `not_after`.

`base_url` is `http` or `https`, with a host, and without userinfo, query, or fragment. Production deployments may forbid `http`. The contract allows it so a local proof can run. That deployment rule is not a second schema.

## Membership credential

`SignedDocument.schemaVersion` stays 1. Membership JSON carries its own `membership_version`. Version 2 is the current membership payload. Service definitions, instances, messages, events, and registry documents do not use this field and stay on their existing shapes.

Required for membership version 2: `membership_version` (integer 2), `credential_id`, `network_id`, `service_id`, `instance_id`, `public_key_id`, `issuer_key_id`, `authorized_capabilities`, `not_before`, `not_after`.

`EnrollmentResult` is the PHP return value of enrollment and renewal. It is not a new wire document and does not change schema version 1 or membership version 2. The signed bytes remain the membership payload. Consumers still verify that payload before trusting it.

`public_key_id` is the member's key id. `issuer_key_id` is the authority that signs the membership. The signature covers both. A verifier selects the issuer public key from trusted configuration. It does not select that key from `issuer_key_id`, from `public_key_id`, or from the JWS `kid`. After verification, `issuer_key_id` and the signature `kid` must both name that configured issuer. `public_key_id` does not prove the member possesses the private key.

`authorized_capabilities` is a list of capability names (`business`, `aggregator`, `registry`, `discovery`, `synchronous_communication`, `message_publish`, `message_consume`, `event_publish`, `event_consume`, `synchronization`, `documentation`). Duplicates are invalid. An empty list authorizes nothing. Aggregator and registry are separate names, so one can be present without the other. These names are the network grant. They are not effective capabilities. Effective use is still installed modules ∩ enabled configuration ∩ this list. Configuration cannot add a name that is absent here.

No private key and no raw shared secret.

### Previous membership payload

The 0.1.0 membership object has no `membership_version` and no `issuer_key_id`. It listed `credential_id`, `network_id`, `service_id`, `instance_id`, `public_key_id`, `authorized_capabilities`, `not_before`, and `not_after`.

That object is not version 2. Consumers reject it. They do not copy `public_key_id` into `issuer_key_id`, and they do not treat a signature by the member key as a network grant. Missing issuer identity fails closed.

## Invocation metadata

The HTTP request line and body are the GEMVC request to `{base_url}{path}` from the instance record and the endpoint descriptor.

Headers below are unverified transport data. Verified identity is established by the authenticator, not by the presence of a header. `HeaderMap` compares names case-insensitively and keeps the original spelling. Repeated names stay repeated entries. Values are not joined with a comma, because joining would change the meaning of headers that HTTP does not combine that way. A forwarder copies the entries in order. It does not invent a combined value, and it does not read identity from the map.

| Header | Required | Meaning |
|---|---|---|
| `traceparent` | No | Provisional. GEMVC TraceKit does not currently read it. |
| `X-Gemvc-Trace-Id` | No | 32 lowercase hex characters. Copy of the local APM trace id. |
| `X-Gemvc-Correlation-Id` | No | Caller-chosen correlation id. |
| `Authorization` | When policy is `user` or `user_and_workload` | End-user credential. Treated as `UnverifiedMaterial` until `UserAuthenticator` runs. |

Workload authentication header name is provisional: `X-Gemvc-Workload-Token`. The token format is not fixed in schema version 1.

Hop-by-hop headers are not part of `HeaderMap` and must not be forwarded.

Mesh failures that happen before a downstream response use this JSON body and an HTTP status chosen by the implementation:

```json
{"mesh_error": {"code": "no_suitable_instance", "message": "human readable"}}
```

`code` is a stable token. Downstream 400, 401, 403, 404, 422, and 500 bodies are returned as the downstream service sent them. They are not wrapped in `mesh_error`.

## Message envelope

Required: `message_id`, `target_service`, `command`, `body` (JSON), `idempotency_key`, `attempt` (integer ≥ 1), `delivery` (`at_most_once` or `at_least_once`).

Optional: `correlation_id`, `trace_id`.

There is no exactly-once value.

## Event envelope

Required: `event_id`, `type` (dotted lowercase, such as `sales.order.completed`), `schema_version` (integer ≥ 1), `occurred_at`, `body`.

Optional: `ordering_key`, `trace_id`.

Consumer progress is not inside the event. It is an adapter offset (`stream`, `token`). Replay is a seek to an earlier token. Schema version 1 does not define a cross-broker offset encoding.

## Registry synchronization

A change object: `kind` (`upsert_definition`, `upsert_instance`, `remove_instance`, `revoke`), `revision`, `document` (the signed payload plus detached signature), optional `previous_revision`.

A snapshot: `revision`, `captured_at`, `definitions`, `instances`, `revocations`, each a list of signed documents.

Disposition values: `applied`, `duplicate`, `stale`, `conflict`. Conflict means the same revision and different bytes, both signatures valid. The local node keeps the document it already has. Schema version 1 does not define a merge.

Consistency is whatever the storage adapter provides. A file bundle and etcd are both legal implementations and do not offer the same freshness.
