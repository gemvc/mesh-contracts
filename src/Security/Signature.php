<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\KeyId;

/**
 * Detached signature. The payload is carried separately so the algorithm can change
 * without a new DTO. Initial implementations are expected to use detached JWS (RFC 7515),
 * with RS256 as the first algorithm. That choice is not encoded here.
 */
final readonly class Signature
{
    public function __construct(
        public KeyId $keyId,
        public string $algorithm,
        public string $value,
    ) {
        if ($algorithm === '' || strlen($algorithm) > 32) {
            throw new InvalidContractException('Signature algorithm id must be 1 to 32 characters.');
        }
        if (preg_match('#^[A-Za-z0-9+/_-]+={0,2}$#', $value) !== 1 || strlen($value) > 8192) {
            throw new InvalidContractException('Signature value must be base64url or base64 without whitespace.');
        }
    }
}
