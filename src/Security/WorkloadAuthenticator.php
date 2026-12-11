<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\AuthenticationFailed;

/**
 * Turns unverified workload material into a verified member context.
 * A shared-secret family HMAC can be a temporary adapter. It is not this type's definition.
 *
 * @throws AuthenticationFailed
 */
interface WorkloadAuthenticator
{
    public function authenticate(UnverifiedMaterial $presented): VerifiedWorkloadContext;
}
