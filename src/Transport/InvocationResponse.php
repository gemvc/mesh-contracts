<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Transport;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;

/**
 * A real downstream HTTP response, including 400, 401, 403, 404, 422, and 500.
 * Absence of any response is {@see \Gemvc\Mesh\Contracts\Exception\TransportException}, which this constructor does not raise.
 *
 * This is not `Gemvc\Response\Contracts\ResponseInterface`. That interface emits bytes on a SAPI or OpenSwoole connection.
 * Mesh participants that are not GEMVC cannot implement an emitter, so the wire result is this value.
 */
final readonly class InvocationResponse
{
    public function __construct(
        public int $status,
        public HeaderMap $headers,
        public ApplicationPayload $payload,
    ) {
        if ($status < 100 || $status > 599) {
            throw new InvalidContractException('HTTP status must be between 100 and 599.');
        }
        $headers->rejectPayloadMetadata();
        if ($payload->size() > 5242880) {
            throw new InvalidContractException('Invocation response body must be at most 5 MiB.');
        }
    }

    public function isDownstreamError(): bool
    {
        return $this->status >= 400;
    }
}
