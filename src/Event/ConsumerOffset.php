<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Event;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/** Opaque progress token. Adapters define the token's meaning (Kafka offset, file position). */
final readonly class ConsumerOffset
{
    public function __construct(
        public string $stream,
        public string $token,
    ) {
        if (preg_match('/^[a-z0-9][a-z0-9._-]{0,127}$/', $stream) !== 1) {
            throw new InvalidContractException('Event stream name is invalid.');
        }
        if ($token === '' || strlen($token) > 256) {
            throw new InvalidContractException('Consumer offset token must be 1 to 256 characters.');
        }
    }
}
