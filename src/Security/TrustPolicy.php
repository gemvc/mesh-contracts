<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Identity\MembershipCredential;
use Gemvc\Mesh\Contracts\Identity\TrustAnchor;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Interprets credential lifetime, issuer match, and revocation freshness.
 * Signature bytes are checked by {@see SignatureVerifier} before this method runs.
 * The anchor is an issuer key from trusted configuration, not a key id taken from the credential.
 *
 * Consumers: every member before it honors a peer.
 * Implementations: a pure policy object. No network I/O is implied.
 *
 * A matching anchor has algorithm RS256 in the RS256 implementation, and `keyId` equal to
 * {@see MembershipCredential::$issuerKeyId}. Equality with `publicKeyId` is not a match.
 *
 * Required mapping after an anchor match:
 * - {@see RevocationObservationKind::Absent} and a credential that {@see MembershipCredential::covers()} now:
 *   {@see MembershipState::Active}. Outside the window: {@see MembershipState::Expired}.
 * - {@see RevocationObservationKind::Effective} when {@see \Gemvc\Mesh\Contracts\Identity\RevocationRecord::appliesTo()}
 *   is true: {@see MembershipState::Revoked}.
 * - {@see RevocationObservationKind::Effective} when the record does not apply:
 *   {@see MembershipState::UnrelatedRevocation}. That is not revocation and not verified absence.
 * - {@see RevocationObservationKind::Stale}: {@see MembershipState::StaleRevocation},
 *   including when a record is attached. Stale data is not an applicability decision.
 * - {@see RevocationObservationKind::Unavailable}: {@see MembershipState::RevocationUnavailable}.
 *
 * Anchor mismatch is {@see MembershipState::Untrusted}.
 * Stale, unavailable, unrelated, revoked, expired, and untrusted results are not {@see MembershipState::Active}.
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
