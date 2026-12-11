<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Support\PublicMaterial;

/** A request to join. Possession of the private key is proven by a separate signature over `challenge`. */
final readonly class EnrollmentRequest
{
    public function __construct(
        public NetworkId $networkId,
        public ServiceId $serviceId,
        public InstanceId $instanceId,
        public KeyId $publicKeyId,
        public PublicMaterial $publicKey,
        public string $challenge,
    ) {
        if ($challenge === '' || strlen($challenge) > 256) {
            throw new InvalidContractException('Enrollment challenge must be 1 to 256 characters.');
        }
    }
}
