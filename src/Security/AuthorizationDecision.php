<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

/** Named decision. Callers must not treat an exception and a Deny as the same channel. */
enum AuthorizationDecision: string
{
    case Allow = 'allow';
    case Deny = 'deny';
}
