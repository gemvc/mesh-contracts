# Reuse of existing GEMVC contracts

This package does not depend on other GEMVC packages. The following were inspected and left in place.

| Existing contract | Decision |
|---|---|
| `Gemvc\Response\Contracts\ResponseInterface` (`gemvc/response-contracts` 1.0.0) | Not reused. It is an emitter (`getStatusCode`, `show`, `showSwoole`) tied to a PHP SAPI or OpenSwoole connection. Non-GEMVC members cannot implement it. `InvocationResponse` is the portable status, headers, and body. Adapters that are GEMVC apps may still emit a `ResponseInterface` at the edge. |
| `Gemvc\Core\Apm\ApmInterface` (`gemvc/apm-contracts` 1.6.1) | Not duplicated. Span lifecycle stays there. `TraceContext` only carries `traceId`, `spanId`, and `correlationId` so an adapter can copy `getTraceId()` onto a call. |
| `Gemvc\Http\Auth\TokenVerifierInterface` | Not reused. `decode(): \stdClass` is an untyped user-token parser inside `gemvc/library`, and it requires `firebase/php-jwt`. `UserAuthenticator` returns `VerifiedUserContext` and stays algorithm-neutral. |
| `Gemvc\Core\ServiceMap` and `Gemvc\Http\ServiceCall` | Not reused. They are a static URL map and a final family-HMAC caller inside `gemvc/library`. `ServiceResolver` and `SynchronousInvoker` are the mesh equivalents. |
| `Gemvc\Database\Connection\Contracts\ConnectionInterface` | Unrelated to mesh membership. Not wrapped. |

No second tracing interface is defined.
