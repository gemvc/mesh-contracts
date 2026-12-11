<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Routing;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Manifest\HttpMethod;

/**
 * External convention `/{serviceId}/{apiService}/{apiMethod}`.
 * Example: POST /payment/invoice/pay.
 */
final readonly class LogicalRoute
{
    public function __construct(
        public ServiceId $serviceId,
        public string $apiService,
        public string $apiMethod,
        public HttpMethod $httpMethod,
    ) {
        if (preg_match('/^[A-Za-z][A-Za-z0-9]{0,63}$/', $apiService) !== 1) {
            throw new InvalidContractException('Route API service name is invalid.');
        }
        if (preg_match('/^[A-Za-z][A-Za-z0-9]{0,63}$/', $apiMethod) !== 1) {
            throw new InvalidContractException('Route API method name is invalid.');
        }
    }
}
