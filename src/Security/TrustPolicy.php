<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Identity\MembershipCredential;
use Gemvc\Mesh\Contracts\Identity\TrustAnchor;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Interprets credential lifetime, anchor match, and revocation freshness.
 * Signature bytes are checked by {@see SignatureVerifier} before this method runs.
 *
 * Consumers: every member before it honors a peer.
 * Implementations: a pure policy object. No network I/O is implied.
 *
 * Required mapping:
 * - {@see RevocationObservationKind::Absent} and a credential that {@see MembershipCredential::covers()} now,
 *   with a matching anchor: {@see MembershipState::Active}. Outside the window: {@see MembershipState::Expired}.
 * - {@see RevocationObservationKind::Effective}: {@see MembershipState::Revoked}.
 * - {@see RevocationObservationKind::Stale}: {@see MembershipState::StaleRevocation}.
 * - {@see RevocationObservationKind::Unavailable}: {@see MembershipState::RevocationUnavailable}.
 *
 * Stale and unavailable results are not {@see MembershipState::Active}.
 * Anchor mismatch remains {@see MembershipState::Untrusted}.
 */
interface TrustPolicy
{
    public function evaluate(
        MembershipCredential $credential,
        TrustAnchor $anchor,
        UtcTimestamp $now,
        RevocationObservation $revocation,
    ): MembershipState;
}
