# gemvc/mesh-contracts 0.4.0

Breaking change from 0.3.0. No transport package is included.

- `ApplicationPayload` holds raw application bytes, a media type and its parameters, optional content encoding, and an optional schema reference. `size()` and `sha256()` are derived from the bytes. The type does not parse those bytes and does not cap their length.
- `InvocationRequest`, `InvocationResponse`, `Message`, and `EventEnvelope` use that payload. HTTP still rejects a request body above 1 MiB and a response body above 5 MiB. Message and event contracts still have no byte cap. The adapter enforces its own cap.
- Manifest version 2 replaces `EndpointDescriptor` with `OperationRef`, `HttpEndpoint`, `MessageEndpoint`, and `EventEndpoint`. Version 1 manifests are rejected.
- `CanonicalBinding` produces `v2|{domain}|{sha256}`. Version 1 strings fail `assertVersion2()`. Adapters choose the field order for their domain. mesh-identity does not interpret those fields.
- `PayloadStatement` signs command or event identity together with the payload digest and content metadata. A valid signature is not permission to repeat the business operation. Current membership assessment is not proof of publication-time authorization.

Plain HTTP and HTTPS both remain legal instance base URLs. Plain HTTP does not provide confidentiality or TLS server authentication. A request proof does not authenticate the response. The response statement mesh-http must sign is described in `docs/WIRE.md` and is not implemented here.
