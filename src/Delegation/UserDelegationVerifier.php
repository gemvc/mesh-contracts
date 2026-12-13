<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\AuthenticationFailed;
use Gemvc\Mesh\Contracts\Security\UnverifiedMaterial;
use Gemvc\Mesh\Contracts\Security\VerifiedWorkloadContext;

/**
 * Verifies a compact user-delegation statement against an already verified grant and workload.
 * A member signature without a grant is not user identity.
 *
 * @throws AuthenticationFailed
 */
interface UserDelegationVerifier
{
    public function verify(
        UnverifiedMaterial $presented,
        DelegatorGrant $grant,
        VerifiedWorkloadContext $actor,
        DelegationVerificationContext $expected,
    ): VerifiedUserDelegation;
}
