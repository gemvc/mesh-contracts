<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\RevocationRecord;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Freshness of revocation knowledge supplied to {@see TrustPolicy}.
 * This object does not fetch or store revocations.
 */
final readonly class RevocationObservation
{
    public function __construct(
        public RevocationObservationKind $kind,
        public UtcTimestamp $observedAt,
        public ?UtcTimestamp $freshUntil,
        public ?RevocationRecord $record,
    ) {
        if ($kind === RevocationObservationKind::Absent || $kind === RevocationObservationKind::Effective) {
            if ($freshUntil === null || !$freshUntil->isAfter($observedAt)) {
                throw new InvalidContractException('A fresh revocation observation needs freshUntil later than observedAt.');
            }
        }
        if ($kind === RevocationObservationKind::Absent && $record !== null) {
            throw new InvalidContractException('Verified absence does not carry a revocation record.');
        }
        if ($kind === RevocationObservationKind::Effective && $record === null) {
            throw new InvalidContractException('An effective revocation includes its record.');
        }
        if ($kind === RevocationObservationKind::Stale && ($freshUntil === null || $freshUntil->isAfter($observedAt))) {
            throw new InvalidContractException('Stale revocation information has freshUntil at or before observedAt.');
        }
        if ($kind === RevocationObservationKind::Unavailable && ($freshUntil !== null || $record !== null)) {
            throw new InvalidContractException('Unavailable revocation information has no freshness window and no record.');
        }
    }
}
