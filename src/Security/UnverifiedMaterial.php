<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Raw transport material (a header or token string). This type is not a verified context
 * and must not be accepted by {@see PermissionEvaluator}.
 */
final readonly class UnverifiedMaterial
{
    public function __construct(
        public string $scheme,
        public string $material,
    ) {
        if ($scheme === '' || $material === '') {
            throw new InvalidContractException('Unverified material needs a scheme and a value.');
        }
    }
}
