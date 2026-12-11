<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Identity\CredentialId;
use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\ServiceId;

/**
 * A mesh member already authenticated by {@see WorkloadAuthenticator}.
 * This is not an end user. GEMVC {@see \Gemvc\Http\JWTToken} user tokens are not this type.
 */
final readonly class VerifiedWorkloadContext
{
    public function __construct(
        public NetworkId $networkId,
        public ServiceId $serviceId,
        public InstanceId $instanceId,
        public CredentialId $credentialId,
    ) {
    }
}
