<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Local operator limits that cannot create a grant. They only cap statement lifetime and transport policy.
 * HTTPS for delegated hops defaults to required. Workload-only plain HTTP is out of scope of this object.
 */
final readonly class DelegationAuthorityPolicy
{
    public function __construct(
        public int $defaultTtlSeconds = DelegatorGrant::DEFAULT_MAX_TTL_SECONDS,
        public int $absoluteMaxTtlSeconds = DelegatorGrant::ABSOLUTE_MAX_TTL_SECONDS,
        public int $maxHopLimit = DelegatorGrant::REQUIRED_MAX_HOP_LIMIT,
        public bool $requireHttpsForDelegation = true,
    ) {
        if ($absoluteMaxTtlSeconds < 1 || $absoluteMaxTtlSeconds > DelegatorGrant::ABSOLUTE_MAX_TTL_SECONDS) {
            throw new InvalidContractException('Absolute delegation TTL cannot exceed ' . DelegatorGrant::ABSOLUTE_MAX_TTL_SECONDS . ' seconds.');
        }
        if ($defaultTtlSeconds < 1 || $defaultTtlSeconds > $absoluteMaxTtlSeconds) {
            throw new InvalidContractException('Default delegation TTL must be 1 to the absolute maximum.');
        }
        if ($maxHopLimit !== DelegatorGrant::REQUIRED_MAX_HOP_LIMIT) {
            throw new InvalidContractException('Delegation hop limit must be 0 in this contract version.');
        }
    }
}
