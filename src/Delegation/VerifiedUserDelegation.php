<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Security\DelegatedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedWorkloadContext;

/**
 * Destination-side result after grant and statement verification.
 * {@see DelegatedUserContext::$user} roles remain identity roles. Permissions are only {@see $permissions}.
 */
final readonly class VerifiedUserDelegation
{
    /** @var list<string> */
    public array $permissions;

    /**
     * @param list<string> $permissions
     */
    public function __construct(
        public DelegatedUserContext $delegated,
        public GrantId $grantId,
        array $permissions,
        public ?string $tenant,
        public int $expiresAt,
        public string $tokenId,
        public int $sourceUserExpiresAt,
    ) {
        $this->permissions = DelegationRules::uniqueNonEmpty(
            $permissions,
            static fn (string $permission): string => DelegationRules::permission($permission, 'Delegated permission'),
            'Delegated permission',
        );
        if ($this->permissions === []) {
            throw new InvalidContractException('Verified delegation requires an explicit permission list.');
        }
        foreach ($this->permissions as $permission) {
            if (in_array($permission, $this->delegated->user->roles, true)) {
                throw new InvalidContractException('Delegated permissions must not be copied onto user roles.');
            }
        }
        if ($expiresAt < 1 || $sourceUserExpiresAt < $expiresAt) {
            throw new InvalidContractException('Verified delegation must not outlive the source user authorization.');
        }
        if (preg_match('/^[A-Za-z0-9_-]{16,128}$/', $tokenId) !== 1) {
            throw new InvalidContractException('Delegation token id is invalid.');
        }
        if ($tenant !== null) {
            \Gemvc\Mesh\Contracts\Support\Identifier::assert($tenant, 'Tenant');
        }
    }

    public function user(): VerifiedUserContext
    {
        return $this->delegated->user;
    }

    public function workload(): VerifiedWorkloadContext
    {
        return $this->delegated->presenter;
    }
}
