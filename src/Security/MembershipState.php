<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

enum MembershipState: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Revoked = 'revoked';
    case Untrusted = 'untrusted';
    /** Revocation knowledge is past its freshness window. Fail closed. Not the same as verified absence. */
    case StaleRevocation = 'stale_revocation';
    /** Revocation knowledge was not available or not verified. Fail closed. */
    case RevocationUnavailable = 'revocation_unavailable';
}
