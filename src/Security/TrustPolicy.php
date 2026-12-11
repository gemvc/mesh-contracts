<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Identity\MembershipCredential;
use Gemvc\Mesh\Contracts\Identity\RevocationRecord;
use Gemvc\Mesh\Contracts\Identity\TrustAnchor;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Interprets credential lifetime, anchor match, and an optional revocation.
 * Signature bytes are checked by {@see SignatureVerifier} before this method runs.
 *
 * Consumers: every member before it honors a peer.
 * Implementations: a pure policy object. No network I/O is implied.
 * When the revocation list is older than the deployment's max age, implementations return {@see MembershipState::Untrusted}.
 */
interface TrustPolicy
{
    public function evaluate(
        MembershipCredential $credential,
        TrustAnchor $anchor,
        UtcTimestamp $now,
        ?RevocationRecord $revocation,
    ): MembershipState;
}
