<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Supplies grant-revocation knowledge. Unknown knowledge must be stale, unavailable, or unverified.
 * Must not read Mesh Sync membership {@see \Gemvc\Mesh\Contracts\Synchronization\ChangeKind::Revoke}.
 */
interface GrantRevocationSource
{
    public function observe(DelegatorGrant $grant, UtcTimestamp $now): GrantRevocationObservation;
}
