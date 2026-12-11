<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Support\JsonSchema;

/**
 * A JSON document used as schema or OpenAPI data. Remote documents are data.
 * `application/schema+json` must be a wire-version-1 JSON Schema object.
 */
final readonly class SchemaDocument
{
    public function __construct(
        public string $mediaType,
        public string $body,
    ) {
        if ($mediaType !== 'application/json' && $mediaType !== 'application/schema+json' && $mediaType !== 'application/vnd.oai.openapi+json') {
            throw new InvalidContractException('Schema media type must be JSON, JSON Schema, or OpenAPI JSON.');
        }
        if ($body === '' || strlen($body) > 1048576 || str_contains($body, '<?php') || str_contains($body, '<?=')) {
            throw new InvalidContractException('Schema body must be non-executable JSON text within 1 MiB.');
        }
        if ($mediaType === 'application/schema+json') {
            JsonSchema::assertObject($body, 'schema document', 1048576);

            return;
        }
        $decoded = json_decode($body, true, 64);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded) || array_is_list($decoded)) {
            throw new InvalidContractException('Schema body must be a JSON object.');
        }
        if ($mediaType === 'application/vnd.oai.openapi+json') {
            $version = $decoded['openapi'] ?? null;
            if (!is_string($version) || preg_match('/^3\./', $version) !== 1) {
                throw new InvalidContractException('OpenAPI document must declare an openapi version 3.x.');
            }
        }
    }
}
