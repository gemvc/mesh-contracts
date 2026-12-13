<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Freshness of grant-revocation knowledge. Implementations must fail closed on stale, unavailable, and unverified.
 * This object does not fetch or store revocations and does not use Mesh Sync membership revoke.
 */
final readonly class GrantRevocationObservation
{
    public function __construct(
        public GrantRevocationObservationKind $kind,
        public UtcTimestamp $observedAt,
        public ?UtcTimestamp $freshUntil,
        public ?DelegatorGrantRevoke $record,
    ) {
        if ($kind === GrantRevocationObservationKind::Absent || $kind === GrantRevocationObservationKind::Effective) {
            if ($freshUntil === null || !$freshUntil->isAfter($observedAt)) {
                throw new InvalidContractException('A fresh grant revocation observation needs freshUntil later than observedAt.');
            }
        }
        if ($kind === GrantRevocationObservationKind::Absent && $record !== null) {
            throw new InvalidContractException('Verified grant absence does not carry a revoke record.');
        }
        if ($kind === GrantRevocationObservationKind::Effective && $record === null) {
            throw new InvalidContractException('An effective grant revocation includes its record.');
        }
        if ($kind === GrantRevocationObservationKind::Stale && ($freshUntil === null || $freshUntil->isAfter($observedAt))) {
            throw new InvalidContractException('Stale grant revocation information has freshUntil at or before observedAt.');
        }
        if (
            ($kind === GrantRevocationObservationKind::Unavailable || $kind === GrantRevocationObservationKind::Unverified)
            && ($freshUntil !== null || $record !== null)
        ) {
            throw new InvalidContractException('Unavailable or unverified grant revocation has no freshness window and no record.');
        }
    }

    public function failsClosed(): bool
    {
        return $this->kind !== GrantRevocationObservationKind::Absent;
    }
}
