<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Expected values for one user-delegation verification. These come from local policy and the HTTP request,
 * not from caller-supplied identity headers.
 */
final readonly class DelegationVerificationContext
{
    public function __construct(
        public NetworkId $expectedNetwork,
        public ServiceId $expectedDestination,
        public string $expectedApiService,
        public string $expectedApiMethod,
        public string $requestBinding,
        public UtcTimestamp $now,
    ) {
        DelegationRules::operation($expectedApiService . '.' . $expectedApiMethod);
        if ($requestBinding === '' || strlen($requestBinding) > 512) {
            throw new InvalidContractException('Delegation request binding must be 1 to 512 characters.');
        }
        if (!str_starts_with($requestBinding, 'v2|' . DelegationBindingProfile::WorkloadOnly->value . '|')) {
            throw new InvalidContractException('Delegation statement verification requires a Profile W CanonicalBinding of the base request.');
        }
    }
}
