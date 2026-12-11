<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\MembershipRejected;
use Gemvc\Mesh\Contracts\Identity\KeyId;

/**
 * Produces a detached signature with a key that stays inside the implementation.
 *
 * Consumers: enrollment, manifest publication, registry writes.
 * Implementations: an OpenSSL or JWS adapter. This package has no algorithm.
 *
 * @throws MembershipRejected when the local key is missing or the payload is refused
 */
interface Signer
{
    public function sign(string $payloadJson, KeyId $keyId): Signature;
}
