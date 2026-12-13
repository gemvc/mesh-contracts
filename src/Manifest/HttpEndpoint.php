<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Manifest;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/** HTTP publication of one operation. The path is the on-node path. */
final readonly class HttpEndpoint
{
    public function __construct(
        public OperationRef $operation,
        public HttpMethod $httpMethod,
        public string $path,
    ) {
        if (preg_match('#^/[A-Za-z0-9_./-]{1,200}$#', $path) !== 1 || str_contains($path, '//')) {
            throw new InvalidContractException('Endpoint path must be a relative absolute path without traversal.');
        }
        foreach (explode('/', $path) as $segment) {
            if ($segment === '.' || $segment === '..') {
                throw new InvalidContractException('Endpoint path must be a relative absolute path without traversal.');
            }
        }
    }
}
