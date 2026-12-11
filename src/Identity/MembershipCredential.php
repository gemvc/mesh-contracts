<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Node\CapabilitySet;
use Gemvc\Mesh\Contracts\Node\NodeCapability;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Binds one instance of one service to the member's public key id, the issuing authority's key id,
 * a validity period, and the capabilities the network has authorized.
 *
 * `publicKeyId` is the member key. `issuerKeyId` is the authority that signed the membership.
 * They are different roles. A credential does not prove the member holds the private key;
 * proof of possession belongs to enrollment and workload authentication.
 * The private key is intentionally absent.
 * Authorized capabilities are not effective capabilities. Effective use still requires
 * the installed module and the enabled configuration as well.
 */
final readonly class MembershipCredential
{
    public function __construct(
        public CredentialId $credentialId,
        public NetworkId $networkId,
        public ServiceId $serviceId,
        public InstanceId $instanceId,
        public KeyId $publicKeyId,
        public KeyId $issuerKeyId,
        public CapabilitySet $authorizedCapabilities,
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

    public function authorizes(NodeCapability $capability): bool
    {
        return $this->authorizedCapabilities->allows($capability);
    }
}
