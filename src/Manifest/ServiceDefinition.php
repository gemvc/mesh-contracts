<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Manifest;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\Revision;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Identity\TrustAnchor;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Stable API definition. Instance addresses are {@see \Gemvc\Mesh\Contracts\Registry\InstanceRecord}.
 * An empty endpoint list is valid: the node may be a registry or aggregator only.
 */
final readonly class ServiceDefinition
{
    /**
     * @param list<TransportKind> $transports
     * @param list<EndpointDescriptor> $endpoints
     * @param list<TrustAnchor> $publicKeys
     */
    public function __construct(
        public int $manifestVersion,
        public NetworkId $networkId,
        public ServiceId $serviceId,
        public string $contractVersion,
        public Revision $revision,
        public UtcTimestamp $notBefore,
        public UtcTimestamp $notAfter,
        public array $transports,
        public array $endpoints,
        public array $publicKeys,
    ) {
        if ($manifestVersion !== 1) {
            throw new InvalidContractException('Only manifest version 1 is defined.');
        }
        if ($contractVersion === '' || strlen($contractVersion) > 64) {
            throw new InvalidContractException('Contract version must be 1 to 64 characters.');
        }
        if ($revision->value < 1) {
            throw new InvalidContractException('Service definition revision starts at 1.');
        }
        if (!$notAfter->isAfter($notBefore)) {
            throw new InvalidContractException('Service definition notAfter must be later than notBefore.');
        }
        if ($transports === []) {
            throw new InvalidContractException('A service definition names at least one transport.');
        }
        if ($publicKeys === []) {
            throw new InvalidContractException('A service definition names at least one public key.');
        }
        $seen = [];
        foreach ($endpoints as $endpoint) {
            $key = $endpoint->apiService . '/' . $endpoint->apiMethod . '/' . $endpoint->httpMethod->value;
            if (isset($seen[$key])) {
                throw new InvalidContractException('Duplicate endpoint ' . $key . '.');
            }
            $seen[$key] = true;
        }
    }

    public function find(string $apiService, string $apiMethod, HttpMethod $httpMethod): ?EndpointDescriptor
    {
        foreach ($this->endpoints as $endpoint) {
            if (
                $endpoint->apiService === $apiService
                && $endpoint->apiMethod === $apiMethod
                && $endpoint->httpMethod === $httpMethod
            ) {
                return $endpoint;
            }
        }

        return null;
    }
}
