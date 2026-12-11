<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Health;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * One observer's view of one instance. Another node may hold a different observation of the same instance.
 */
final readonly class HealthObservation
{
    public function __construct(
        public InstanceId $observerId,
        public InstanceId $targetId,
        public HealthStatus $status,
        public UtcTimestamp $observedAt,
        public UtcTimestamp $expiresAt,
    ) {
        if ($expiresAt->isBefore($observedAt) || $expiresAt->instant == $observedAt->instant) {
            throw new InvalidContractException('Health observation expiry must be later than the observation time.');
        }
    }

    public function isFresh(UtcTimestamp $now): bool
    {
        return $now->isBefore($this->expiresAt);
    }
}
