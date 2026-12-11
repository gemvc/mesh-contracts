<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Payload JSON plus a detached JWS. The payload is the JWS payload and is not embedded in the signature.
 * Holding this object does not mean the signature was checked.
 * Verifiers return domain objects only after a successful check.
 */
final readonly class SignedDocument
{
    public function __construct(
        public string $payloadJson,
        public Signature $signature,
        public int $schemaVersion,
    ) {
        if ($schemaVersion !== 1) {
            throw new InvalidContractException('Only wire schema version 1 is defined.');
        }
        if ($payloadJson === '' || strlen($payloadJson) > 1048576) {
            throw new InvalidContractException('Signed payload must be 1 byte to 1 MiB.');
        }
        json_decode($payloadJson, true, 64);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidContractException('Signed payload must be JSON.');
        }
    }
}
