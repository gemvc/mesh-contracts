<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

/**
 * Knowledge about a delegator grant, independent of membership {@see \Gemvc\Mesh\Contracts\Synchronization\ChangeKind::Revoke}.
 *
 * Absent is verified not-revoked. Effective is revoked. Stale, unavailable, and unverified all fail closed.
 */
enum GrantRevocationObservationKind: string
{
    case Absent = 'absent';
    case Effective = 'effective';
    case Stale = 'stale';
    case Unavailable = 'unavailable';
    case Unverified = 'unverified';
}
