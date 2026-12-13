<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Security\VerifiedUserContext;

/**
 * Explicit trusted mapping from identity roles to Mesh permissions.
 * Wildcards are rejected. Unmapped roles contribute nothing. This is not authorization of a resource.
 */
final readonly class RolePermissionMap
{
    /** @var array<string, list<string>> */
    public array $permissionsByRole;

    /**
     * @param array<string, list<string>> $permissionsByRole
     */
    public function __construct(array $permissionsByRole)
    {
        if ($permissionsByRole === []) {
            throw new InvalidContractException('A role-to-permission map must contain at least one role.');
        }
        $normalized = [];
        foreach ($permissionsByRole as $role => $permissions) {
            DelegationRules::role($role);
            if ($permissions === []) {
                throw new InvalidContractException('Mapped role ' . $role . ' must list explicit permissions.');
            }
            $normalized[$role] = DelegationRules::uniqueNonEmpty(
                $permissions,
                static fn (string $permission): string => DelegationRules::permission($permission),
                'Mapped permission',
            );
        }
        $this->permissionsByRole = $normalized;
    }

    /**
     * @param list<string> $roles
     * @return list<string>
     */
    public function permissionsForRoles(array $roles): array
    {
        $out = [];
        foreach ($roles as $role) {
            if (!isset($this->permissionsByRole[$role])) {
                continue;
            }
            foreach ($this->permissionsByRole[$role] as $permission) {
                if (!in_array($permission, $out, true)) {
                    $out[] = $permission;
                }
            }
        }

        return $out;
    }

    /**
     * @param list<string> $requested
     * @return list<string>
     */
    public function intersectWithUser(VerifiedUserContext $user, array $requested): array
    {
        $allowed = $this->permissionsForRoles($user->roles);
        $out = [];
        foreach ($requested as $permission) {
            $normalized = DelegationRules::permission($permission);
            if (in_array($normalized, $allowed, true) && !in_array($normalized, $out, true)) {
                $out[] = $normalized;
            }
        }

        return $out;
    }
}
