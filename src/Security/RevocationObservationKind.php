<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

/**
 * What a caller knows about revocation, separate from the membership window.
 * Stale and unavailable both fail closed. They are not verified absence.
 */
enum RevocationObservationKind: string
{
    case Absent = 'absent';
    case Effective = 'effective';
    case Stale = 'stale';
    case Unavailable = 'unavailable';
}
