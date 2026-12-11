<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

final readonly class RenewalRequest
{
    public function __construct(
        public CredentialId $credentialId,
        public UtcTimestamp $requestedNotAfter,
        public string $challenge,
    ) {
        if ($challenge === '' || strlen($challenge) > 256) {
            throw new InvalidContractException('Renewal challenge must be 1 to 256 characters.');
        }
    }
}
