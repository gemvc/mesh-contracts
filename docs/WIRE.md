# Wire format, schema version 1

Security documents, manifests, and envelopes are JSON objects, UTF-8. Timestamps are ISO-8601 with a zero offset (`2026-12-11T18:00:00Z`). Identifiers match `[a-z0-9][a-z0-9._-]{0,127}`.

Application payload bytes are not part of that JSON. They travel beside the envelope. They may be empty, binary, or any media type. The envelope carries the canonical content type, optional content encoding, optional schema reference, and the SHA-256 of the bytes. `ApplicationPayload` computes that digest from the bytes. It does not store a second copy.

Signature boundary for security documents: the signed bytes are the canonical JSON payload. The signature is detached. Application bytes are not placed inside that JSON.

Detached signature representation for schema version 1 is the compact JWS form from RFC 7515: `BASE64URL(protected header)..BASE64URL(signature)`. The payload slot stays empty. The payload JSON is a separate field. `Signature.detachedJws` is that complete string. `Signature::encodedSignature()` is only the third segment. Raw signature bytes are the base64url decoding of that segment and are not stored on the DTO. A verifier decodes them. The header `alg` and `kid` must match the DTO fields. That match is structural, not cryptographic verification.

The algorithm id is a string, not an enum. RS256 is the algorithm the first implementation is expected to use. Ed25519 remains an open choice. This package implements neither.

This wire format is specified so two later adapters can target the same fields. It is not production-qualified until those adapters interoperate.

Private keys are not fields in any document below.

## Service definition

Required: `manifest_version` (2), `network_id`, `service_id`, `contract_version`, `revision` (integer ≥ 1), `not_before`, `not_after`, `transports` (non-empty, each `http`, `message`, or `event`), `http_endpoints`, `message_endpoints`, `event_endpoints` (each possibly empty), `public_keys` (non-empty).

Manifest version 1 is rejected. It is not read as version 2.

`public_keys[]`: `kid`, `alg`, `public` (public PEM or certificate text). Rejecting a PEM `PRIVATE KEY` label is a lexical check. It is not cryptographic validation. `gemvc/mesh-identity` 0.1.2 verifies RSA public PEMs and binds `MemberKeyId` to the SPKI SHA-256. Rejecting a `PRIVATE KEY` label in this package is still only a lexical check. Private keys must never be published.

Every endpoint names `api_service`, `api_method`, `auth` (`public`, `user`, `workload`, `user_and_workload`), `permissions` (required non-empty unless `auth` is `public`), `idempotent`, and optional `input_schema_ref` and `output_schema_ref`. A schema reference is text. It is not required to be JSON Schema.

`http_endpoints[]` also names `http_method` and `path`. `message_endpoints[]` names `command`. `event_endpoints[]` names `type`. A message or event endpoint has no HTTP method and no path. An endpoint whose transport is absent from `transports` is rejected. Duplicate commands, event types, HTTP operation keys, or HTTP path-and-verb pairs are rejected.

When a schema document is JSON Schema or OpenAPI JSON, `SchemaDocument` still accepts `application/json`, `application/schema+json`, and `application/vnd.oai.openapi+json`. A schema object for `application/schema+json` is a JSON object with either a non-empty string `$ref`, or a string `type` of `null`, `boolean`, `object`, `array`, `number`, `integer`, or `string`. A union `type` array is outside that check. The check is lexical. It is not a full JSON Schema validator.

Unknown `auth` or a non-public endpoint with no permissions is a reject.

## Documentation descriptor

Optional. A service definition is valid with no descriptor. Descriptor schema version is `descriptor_version` 1. Any other version is rejected and is not read as version 1.

Required: `descriptor_version`, `service_id`, `path`, `api_version`, `openapi_version`. Optional: `visibility` (`workload` or `public`; omitted means `workload`), `fingerprint` (lowercase SHA-256 hex), `revision` (integer ≥ 1). Unknown fields are rejected, including token and credential fields.

`path` is the on-node path. It begins with `/`, then 1 to 200 characters from `[A-Za-z0-9_./-]`, with no empty, `.`, or `..` segment and no percent-encoding. A trailing slash is an empty segment and is rejected. Absolute URLs, network paths, userinfo, queries, fragments, and backslashes are rejected. The path does not authorize a request.

`api_version` is the API version. `revision` is the descriptor revision. `openapi_version` matches `3.x.y` and is at most 64 bytes. None of these is a Composer package version. The OpenAPI body is not a field. Fingerprint, API version, and OpenAPI version are matched to the end of the string, so a trailing newline is rejected.

This record is not a `ServiceDefinition`. Manifest version 2 is unchanged. Registry storage of the descriptor is not part of this package.

## Instance record

Required: `service_id`, `instance_id`, `definition_revision`, `base_url`, `not_after`.

`base_url` is `http` or `https`, with a host, and without userinfo, query, or fragment. Both schemes are production choices. An explicitly authorized private Docker network may use plain HTTP. Plain HTTP does not provide confidentiality or TLS server authentication. A private address or membership in a Docker network is not identity. Workload authentication stays mandatory on both schemes.

## Membership credential

`SignedDocument.schemaVersion` stays 1. Membership JSON carries its own `membership_version`. Version 2 is the current membership payload. Service definitions use manifest version 2, described above. Messages and events carry application bytes outside this membership object. Registry documents still use schema version 1 for their signed security payload.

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

Required: `message_id`, `target_service`, `command`, `idempotency_key`, `attempt` (integer ≥ 1), `delivery` (`at_most_once` or `at_least_once`), and the application payload beside the envelope.

The envelope records `content_type`, optional `content_encoding`, optional `schema_ref`, and `digest` (SHA-256 hex of the bytes). The bytes themselves are not a JSON field and are not required to be UTF-8. `content_type` is the canonical type, subtype, and parameters from `ApplicationPayload::contentType()`. There is no byte cap in this contract. A broker adapter applies its own deployment cap before it accepts a message.

Optional: `correlation_id`, `trace_id`.

There is no exactly-once value.

## Event envelope

Required: `event_id`, `type` (dotted lowercase, such as `sales.order.completed`), `schema_version` (integer ≥ 1), `occurred_at`, and the application payload beside the envelope.

`occurred_at` is the producer's claimed time. It is not proof that the producer was authorized then. The payload fields match the message envelope: canonical `content_type`, optional `content_encoding`, optional `schema_ref`, `digest`, and the raw bytes. There is no byte cap in this contract. An event adapter applies its own deployment cap.

Optional: `ordering_key`, `trace_id`.

Consumer progress is not inside the event. It is an adapter offset (`stream`, `token`). Replay is a seek to an earlier token. Schema version 1 does not define a cross-broker offset encoding.

## Registry synchronization

A change object: `kind` (`upsert_definition`, `upsert_instance`, `remove_instance`, `revoke`), `revision`, `document` (the signed payload plus detached signature), optional `previous_revision`.

A snapshot: `revision`, `captured_at`, `definitions`, `instances`, `revocations`, each a list of signed documents.

Disposition values: `applied`, `duplicate`, `stale`, `conflict`. Conflict means the same revision and different bytes, both signatures valid. The local node keeps the document it already has. Schema version 1 does not define a merge.

Consistency is whatever the storage adapter provides. A file bundle and etcd are both legal implementations and do not offer the same freshness.

## Application payload metadata

`ApplicationPayload` holds the bytes, a media type, a map of media type parameters, an optional content encoding, and an optional schema reference. The default media type is `application/octet-stream`. Type, subtype, parameter names, and content encoding are lowercased. Parameter values keep their case. Parameters are sorted by name. Duplicate names, control characters, and header injection are rejected. `contentType()` is the single canonical header value. `sha256()` is `hash('sha256', bytes)` and is not stored on the object.

HTTP invocation still rejects a request body above 1 MiB and a response body above 5 MiB. `Content-Type`, `Content-Encoding`, and `Content-Length` are not also stored on `HeaderMap`.

## Binding version 2

`CanonicalBinding::digest($domain, $fields)` hashes a preimage that starts with `gemvc-binding`, the version `2`, the length-prefixed domain, the field count, and each field as `byteLength:bytes`. The returned string is `v2|{domain}|{sha256 hex}`. `assertVersion2()` rejects a `v1|` string.

The published HTTP helper `RequestBinding::encode()` in mesh-identity remains version 1. Its meaning does not change. It does not cover content metadata. A verifier that expects version 2 does not accept version 1, because the strings differ and `assertVersion2()` fails closed.

mesh-identity compares a binding string. It does not interpret HTTP or broker fields. Each operational adapter builds the field list for its domain. The order below is the one that adapter must use. A repeated query key, a non-canonical path, or metadata that cannot be canonicalized fails closed before a digest is produced.

HTTP request fields: method, destination, path, query-pair count, each query name and value in sorted order, payload SHA-256, `contentType()`, content encoding or empty. The same bytes with domain `message` or `event` produce a different digest. Exchange, routing key, topic partition, and delivery tags are not fields.

HTTP response authentication is not implied by a request proof. Before mesh-http treats a response as authenticated, the responding member signs a detached statement, with the existing signer, over canonical JSON containing the request's version 2 binding, the responder network, service, instance, and credential id, the HTTP status, the response payload SHA-256, and the response `contentType()` and content encoding. The caller verifies that signature, the membership, and the digest. That statement is not implemented in this package. It is not a new algorithm. On plain HTTP it authenticates the response bytes and still does not encrypt them.

## Durable payload statement

`PayloadStatement` is the signed description of a command or an event. `canonicalJson()` is alphabetical JSON. Keys: `content_encoding`, `content_type`, `credential_id`, `destination`, `digest`, `envelope_id`, `event_schema_version`, `idempotency_key`, `instance_id`, `network_id`, `operation`, `producer_id`, `schema_ref`, `transport`. A command requires `idempotency_key` and has a null event schema version. An event requires `event_schema_version` and has a null idempotency key. `transport` is `message` or `event`.

The member signs that JSON with the existing detached signer. Changing the message id, event id, or idempotency key changes the JSON and invalidates the signature. Broker attempts and delivery tags are not in the JSON. `matches()` recomputes the digest and the content type from the delivered bytes.

A consumer checks `matches()`, the member signature, and membership using the consumer's clock and a network-scoped revocation observation. The consumer does not pass the statement through workload `ReplayGuard`. A valid signature does not authorize the business operation to run again. Redelivery verifies the same statement, and the idempotency key or event id decides whether the effect runs.

This check uses the consumer's current trust inputs. It does not prove the producer was authorized at publication time. The producer's `occurred_at` is not that proof. Trusted publication-time evidence is a later design. It is not in this package.
