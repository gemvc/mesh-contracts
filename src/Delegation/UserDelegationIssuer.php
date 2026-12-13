<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\AuthenticationFailed;
use Gemvc\Mesh\Contracts\Exception\AuthorizationDenied;
use Gemvc\Mesh\Contracts\Security\UnverifiedMaterial;
use Gemvc\Mesh\Contracts\Security\VerifiedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedWorkloadContext;

/**
 * Mints a compact user-delegation statement. Implementations live in mesh-identity.
 *
 * @throws AuthenticationFailed
 * @throws AuthorizationDenied
 */
interface UserDelegationIssuer
{
    /**
     * @param list<string> $requestedPermissions
     */
    public function issue(
        DelegatorGrant $grant,
        VerifiedUserContext $user,
        VerifiedWorkloadContext $actor,
        RolePermissionMap $rolePermissions,
        string $destinationServiceId,
        string $apiService,
        string $apiMethod,
        string $requestBinding,
        int $ttlSeconds,
        int $sourceUserExpiresAt,
        ?string $tenant,
        array $requestedPermissions,
    ): UnverifiedMaterial;
}
