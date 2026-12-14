<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * A collection of separate service documents. It is not a merged OpenAPI specification.
 * It contains no callbacks and no code to execute.
 */
final readonly class FederatedDocument
{
    /** @param list<ServiceDocument> $services */
    public function __construct(
        public array $services,
        public UtcTimestamp $generatedAt,
    ) {
        if ($services === []) {
            throw new InvalidContractException('A federated document names at least one service.');
        }
        $seen = [];
        foreach ($services as $service) {
            if (isset($seen[$service->serviceId->value])) {
                throw new InvalidContractException('Federated document contains a duplicate service id.');
            }
            $seen[$service->serviceId->value] = true;
        }
    }
}
