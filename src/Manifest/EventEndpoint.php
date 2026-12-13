<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Manifest;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/** Event publication of one operation. It has no HTTP method or path. */
final readonly class EventEndpoint
{
    public function __construct(
        public OperationRef $operation,
        public string $eventType,
    ) {
        if (preg_match('/^[a-z0-9]+(\.[a-z0-9]+){1,8}$/', $eventType) !== 1) {
            throw new InvalidContractException('Event type must be dotted lowercase identifiers.');
        }
    }
}
