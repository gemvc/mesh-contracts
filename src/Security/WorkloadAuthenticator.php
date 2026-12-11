<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\AuthenticationFailed;

/**
 * Turns unverified workload material into a verified member context.
 *
 * Consumers: peers and the aggregator capability when it calls another member.
 * Implementations: a future identity module. This package does not verify signatures.
 *
 * The implementation must:
 * - take identity only from a successful check of `$presented` against `$expected`;
 * - reject material whose network, audience, or destination does not match `$expected`;
 * - reject a credential that does not cover `$expected->now`;
 * - when `$expected->requestBinding` is set, reject material that does not cover that binding;
 * - ignore identity claimed only by HTTP headers. A header map is not an argument of this method.
 *
 * A shared-secret family HMAC can be a temporary adapter. It is not this type's definition.
 * End-user authentication is {@see UserAuthenticator}, not this interface.
 *
 * @throws AuthenticationFailed
 */
interface WorkloadAuthenticator
{
    public function authenticate(
        UnverifiedMaterial $presented,
        WorkloadAuthenticationContext $expected,
    ): VerifiedWorkloadContext;
}
