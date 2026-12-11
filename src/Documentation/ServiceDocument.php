<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

use Gemvc\Mesh\Contracts\Identity\ServiceId;

/** One service's OpenAPI document. Generation and HTML rendering are out of this package. */
final readonly class ServiceDocument
{
    public function __construct(
        public ServiceId $serviceId,
        public SchemaDocument $openApi,
        public string $contractVersion,
    ) {
        if ($contractVersion === '' || strlen($contractVersion) > 64) {
            throw new \Gemvc\Mesh\Contracts\Exception\InvalidContractException('Document contract version is invalid.');
        }
    }
}
