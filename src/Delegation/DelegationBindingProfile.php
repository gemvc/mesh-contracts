<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

/**
 * CanonicalBinding version 2 domains for Mesh HTTP adapters.
 * Profile W must remain the published nine-field `http` digest. Profile D is a different domain.
 */
enum DelegationBindingProfile: string
{
    case WorkloadOnly = 'http';
    case Delegated = 'http-delegation';
}
