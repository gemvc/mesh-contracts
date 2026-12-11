<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Binds one instance of one service to one public key id inside one network.
 * The private key is intentionally absent.
 */
final readonly class MembershipCredential
{
    public function __construct(
        public CredentialId $credentialId,
        public NetworkId $networkId,
        public ServiceId $serviceId,
        public InstanceId $instanceId,
        public KeyId $publicKeyId,
        public UtcTimestamp $notBefore,
        public UtcTimestamp $notAfter,
    ) {
        if (!$notAfter->isAfter($notBefore)) {
            throw new InvalidContractException('Membership notAfter must be later than notBefore.');
        }
    }

    public function covers(UtcTimestamp $now): bool
    {
        return !$now->isBefore($this->notBefore) && $now->isBefore($this->notAfter);
    }
}
