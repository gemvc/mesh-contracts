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
 * Empty endpoint lists are valid: the node may be a registry or aggregator only.
 * Manifest version 2 replaces version 1. A version 1 document is not reinterpreted.
 */
final readonly class ServiceDefinition
{
    /**
     * @param list<TransportKind> $transports
     * @param list<HttpEndpoint> $httpEndpoints
     * @param list<MessageEndpoint> $messageEndpoints
     * @param list<EventEndpoint> $eventEndpoints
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
        public array $httpEndpoints,
        public array $messageEndpoints,
        public array $eventEndpoints,
        public array $publicKeys,
    ) {
        if ($manifestVersion !== 2) {
            throw new InvalidContractException('Only manifest version 2 is defined.');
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
        $declared = [];
        foreach ($transports as $transport) {
            if (isset($declared[$transport->value])) {
                throw new InvalidContractException('Duplicate transport ' . $transport->value . '.');
            }
            $declared[$transport->value] = true;
        }
        $this->assertHttp($httpEndpoints, isset($declared[TransportKind::Http->value]));
        $this->assertMessages($messageEndpoints, isset($declared[TransportKind::Message->value]));
        $this->assertEvents($eventEndpoints, isset($declared[TransportKind::Event->value]));
    }

    public function findHttp(string $apiService, string $apiMethod, HttpMethod $httpMethod): ?HttpEndpoint
    {
        foreach ($this->httpEndpoints as $endpoint) {
            if (
                $endpoint->operation->apiService === $apiService
                && $endpoint->operation->apiMethod === $apiMethod
                && $endpoint->httpMethod === $httpMethod
            ) {
                return $endpoint;
            }
        }

        return null;
    }

    public function findMessage(string $commandName): ?MessageEndpoint
    {
        foreach ($this->messageEndpoints as $endpoint) {
            if ($endpoint->commandName === $commandName) {
                return $endpoint;
            }
        }

        return null;
    }

    public function findEvent(string $eventType): ?EventEndpoint
    {
        foreach ($this->eventEndpoints as $endpoint) {
            if ($endpoint->eventType === $eventType) {
                return $endpoint;
            }
        }

        return null;
    }

    /**
     * @param list<HttpEndpoint> $endpoints
     */
    private function assertHttp(array $endpoints, bool $enabled): void
    {
        $seen = [];
        foreach ($endpoints as $endpoint) {
            if (!$enabled) {
                throw new InvalidContractException('HTTP endpoint requires the http transport.');
            }
            $operation = $endpoint->operation->apiService . '/' . $endpoint->operation->apiMethod . '/' . $endpoint->httpMethod->value;
            $path = $endpoint->httpMethod->value . ' ' . $endpoint->path;
            if (isset($seen[$operation]) || isset($seen[$path])) {
                throw new InvalidContractException('Duplicate HTTP endpoint ' . $operation . '.');
            }
            $seen[$operation] = true;
            $seen[$path] = true;
        }
    }

    /**
     * @param list<MessageEndpoint> $endpoints
     */
    private function assertMessages(array $endpoints, bool $enabled): void
    {
        $seen = [];
        foreach ($endpoints as $endpoint) {
            if (!$enabled) {
                throw new InvalidContractException('Message endpoint requires the message transport.');
            }
            $operation = $endpoint->operation->apiService . '/' . $endpoint->operation->apiMethod;
            if (isset($seen['command:' . $endpoint->commandName]) || isset($seen['operation:' . $operation])) {
                throw new InvalidContractException('Duplicate message endpoint ' . $endpoint->commandName . '.');
            }
            $seen['command:' . $endpoint->commandName] = true;
            $seen['operation:' . $operation] = true;
        }
    }

    /**
     * @param list<EventEndpoint> $endpoints
     */
    private function assertEvents(array $endpoints, bool $enabled): void
    {
        $seen = [];
        foreach ($endpoints as $endpoint) {
            if (!$enabled) {
                throw new InvalidContractException('Event endpoint requires the event transport.');
            }
            $operation = $endpoint->operation->apiService . '/' . $endpoint->operation->apiMethod;
            if (isset($seen['type:' . $endpoint->eventType]) || isset($seen['operation:' . $operation])) {
                throw new InvalidContractException('Duplicate event endpoint ' . $endpoint->eventType . '.');
            }
            $seen['type:' . $endpoint->eventType] = true;
            $seen['operation:' . $operation] = true;
        }
    }
}
