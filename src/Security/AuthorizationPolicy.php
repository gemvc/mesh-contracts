<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Fail closed. A non-public endpoint without an explicit permission list cannot be constructed.
 * The permission "*" is rejected. Method names are not permissions.
 */
final readonly class AuthorizationPolicy
{
    /** @param list<string> $permissions */
    public function __construct(
        public AuthRequirement $requirement,
        public array $permissions,
    ) {
        if ($requirement !== AuthRequirement::Public && $permissions === []) {
            throw new InvalidContractException('A non-public endpoint requires an explicit permission list.');
        }
        foreach ($permissions as $permission) {
            if (preg_match('/^[a-z0-9][a-z0-9._-]{0,63}$/', $permission) !== 1) {
                throw new InvalidContractException('Permission must be an explicit identifier, not a wildcard.');
            }
        }
    }
}
