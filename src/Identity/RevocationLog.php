<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Exception\MembershipRejected;
use Gemvc\Mesh\Contracts\Security\SignedDocument;

/**
 * Append a signed revocation. Reading revocations is part of {@see \Gemvc\Mesh\Contracts\Security\TrustPolicy}.
 *
 * Consumers: registry and synchronization modules.
 * Implementations: the registry writer. Duplicate serials are rejected.
 *
 * @throws MembershipRejected when the signature or serial is not acceptable
 */
interface RevocationLog
{
    public function append(SignedDocument $signedRevocation): void;
}
