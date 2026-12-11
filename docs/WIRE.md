# Wire format, schema version 1

JSON objects, UTF-8. Timestamps are ISO-8601 with a zero offset (`2026-12-11T18:00:00Z`). Identifiers match `[a-z0-9][a-z0-9._-]{0,127}`.

Signature boundary: the signed bytes are the canonical JSON payload. The signature is detached.

Provisional, not finalized: encoding of the detached signature is a JWS detached signature (RFC 7515). The first implementation should use RS256. Ed25519 remains an open choice. `Signature.algorithm` carries the name so verifiers can refuse an unexpected algorithm. This package does not implement either algorithm.

Private keys are not fields in any document below.

## Service definition

Required: `manifest_version` (1), `network_id`, `service_id`, `contract_version`, `revision` (integer ≥ 1), `not_before`, `not_after`, `transports` (non-empty, each `http`, `message`, or `event`), `endpoints` (possibly empty), `public_keys` (non-empty).

`public_keys[]`: `kid`, `alg`, `public` (public PEM or certificate text).

`endpoints[]`: `api_service`, `api_method`, `http_method`, `transport`, `path`, `auth` (`public`, `user`, `workload`, `user_and_workload`), `permissions` (required non-empty unless `auth` is `public`), `input_schema` (JSON Schema object), `output_schema`, `idempotent` (boolean).

Unknown `auth` or a non-public endpoint with no permissions is a reject.

## Instance record

Required: `service_id`, `instance_id`, `definition_revision`, `base_url`, `not_after`.

`base_url` is `http` or `https`, with a host, and without userinfo, query, or fragment. Production deployments may forbid `http`. The contract allows it so a local proof can run. That deployment rule is not a second schema.

## Membership credential

Required: `credential_id`, `network_id`, `service_id`, `instance_id`, `public_key_id`, `not_before`, `not_after`.

No private key and no raw shared secret.

## Invocation metadata

The HTTP request line and body are the GEMVC request to `{base_url}{path}` from the instance record and the endpoint descriptor.

Headers below are unverified transport data. Verified identity is established by the authenticator, not by the presence of a header.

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
