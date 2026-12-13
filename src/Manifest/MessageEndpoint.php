<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Manifest;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/** Command publication of one operation. It has no HTTP method or path. */
final readonly class MessageEndpoint
{
    public function __construct(
        public OperationRef $operation,
        public string $commandName,
    ) {
        if (preg_match('/^[a-z0-9][a-z0-9._-]{0,127}$/', $commandName) !== 1) {
            throw new InvalidContractException('Command name is invalid.');
        }
    }
}
