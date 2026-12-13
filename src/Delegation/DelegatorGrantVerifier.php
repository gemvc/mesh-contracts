<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\AuthenticationFailed;
use Gemvc\Mesh\Contracts\Identity\TrustAnchor;
use Gemvc\Mesh\Contracts\Security\SignedDocument;
use Gemvc\Mesh\Contracts\Security\VerifiedWorkloadContext;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Verifies an issuer-signed delegator grant against a configured membership issuer anchor.
 * Implementations live in mesh-identity. This package does not verify signatures.
 *
 * @throws AuthenticationFailed
 */
interface DelegatorGrantVerifier
{
    public function verify(
        SignedDocument $presented,
        TrustAnchor $issuer,
        VerifiedWorkloadContext $actor,
        UtcTimestamp $now,
    ): DelegatorGrant;
}
