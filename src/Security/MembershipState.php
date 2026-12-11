<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

enum MembershipState: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Revoked = 'revoked';
    case Untrusted = 'untrusted';
}
