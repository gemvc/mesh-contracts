<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Manifest;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Security\AuthorizationPolicy;

/**
 * One explicitly published endpoint. Unpublished PHP methods have no descriptor.
 * `path` is the on-node path. The external mesh path is `/{serviceId}/{apiService}/{apiMethod}`.
 */
final readonly class EndpointDescriptor
{
    public function __construct(
        public string $apiService,
        public string $apiMethod,
        public HttpMethod $httpMethod,
        public TransportKind $transport,
        public string $path,
        public AuthorizationPolicy $policy,
        public string $inputSchemaJson,
        public string $outputSchemaJson,
        public bool $idempotent,
    ) {
        if (preg_match('/^[A-Za-z][A-Za-z0-9]{0,63}$/', $apiService) !== 1) {
            throw new InvalidContractException('API service name must be a letter followed by letters or digits.');
        }
        if (preg_match('/^[A-Za-z][A-Za-z0-9]{0,63}$/', $apiMethod) !== 1) {
            throw new InvalidContractException('API method name must be a letter followed by letters or digits.');
        }
        if (preg_match('#^/[A-Za-z0-9_./-]{1,200}$#', $path) !== 1 || str_contains($path, '..') || str_contains($path, '//')) {
            throw new InvalidContractException('Endpoint path must be a relative absolute path without traversal.');
        }
        self::assertJsonSchema($inputSchemaJson, 'input');
        self::assertJsonSchema($outputSchemaJson, 'output');
    }

    private static function assertJsonSchema(string $json, string $label): void
    {
        if ($json === '' || strlen($json) > 65536) {
            throw new InvalidContractException($label . ' schema must be 1 byte to 64 KiB of JSON.');
        }
        if (str_contains($json, '<?php')) {
            throw new InvalidContractException($label . ' schema must be data, not PHP source.');
        }
        json_decode($json, true, 64);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidContractException($label . ' schema must be JSON.');
        }
    }
}
