<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Support\PublicMaterial;

/**
 * A public trust root or a published service key.
 * `algorithm` is an identifier such as "RS256" or "EdDSA". This package does not implement it.
 */
final readonly class TrustAnchor
{
    public function __construct(
        public KeyId $keyId,
        public string $algorithm,
        public PublicMaterial $publicKey,
    ) {
        if ($algorithm === '' || strlen($algorithm) > 32) {
            throw new \Gemvc\Mesh\Contracts\Exception\InvalidContractException('Algorithm id must be 1 to 32 characters.');
        }
    }
}
