<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/** JSON Schema or an OpenAPI fragment. Remote documents are data. A PHP open tag is rejected. */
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
        json_decode($body, true, 64);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidContractException('Schema body must be JSON.');
        }
    }
}
