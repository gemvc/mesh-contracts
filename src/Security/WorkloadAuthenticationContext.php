<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Expected checks for one workload authentication. These values come from local policy,
 * not from caller-supplied identity headers.
 */
final readonly class WorkloadAuthenticationContext
{
    public function __construct(
        public NetworkId $expectedNetwork,
        public string $audience,
        public ServiceId $destinationService,
        public UtcTimestamp $now,
        public ?string $requestBinding,
    ) {
        if ($audience === '' || strlen($audience) > 256) {
            throw new InvalidContractException('Workload audience must be 1 to 256 characters.');
        }
        if ($requestBinding !== null && ($requestBinding === '' || strlen($requestBinding) > 512)) {
            throw new InvalidContractException('Request binding, when set, must be 1 to 512 characters.');
        }
    }
}
