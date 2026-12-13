<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Manifest;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Security\AuthorizationPolicy;
use Gemvc\Mesh\Contracts\Support\UnparsedReference;

/** Operation name and authorization shared by every transport descriptor. */
final readonly class OperationRef
{
    public ?string $inputSchemaRef;

    public ?string $outputSchemaRef;

    public function __construct(
        public string $apiService,
        public string $apiMethod,
        public AuthorizationPolicy $policy,
        public bool $idempotent,
        ?string $inputSchemaRef = null,
        ?string $outputSchemaRef = null,
    ) {
        if (preg_match('/^[A-Za-z][A-Za-z0-9]{0,63}$/', $apiService) !== 1) {
            throw new InvalidContractException('API service name must be a letter followed by letters or digits.');
        }
        if (preg_match('/^[A-Za-z][A-Za-z0-9]{0,63}$/', $apiMethod) !== 1) {
            throw new InvalidContractException('API method name must be a letter followed by letters or digits.');
        }
        $this->inputSchemaRef = UnparsedReference::optional($inputSchemaRef, 'Input schema reference');
        $this->outputSchemaRef = UnparsedReference::optional($outputSchemaRef, 'Output schema reference');
    }
}
