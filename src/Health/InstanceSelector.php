<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Health;

use Gemvc\Mesh\Contracts\Exception\NoSuitableInstanceException;
use Gemvc\Mesh\Contracts\Registry\InstanceRecord;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Choose one instance from candidates this node still considers usable.
 *
 * @param list<InstanceRecord> $candidates
 * @param list<HealthObservation> $observations observations made by this node
 *
 * @throws NoSuitableInstanceException when none are unexpired and ready
 */
interface InstanceSelector
{
    /**
     * @param list<InstanceRecord> $candidates
     * @param list<HealthObservation> $observations
     */
    public function select(
        array $candidates,
        array $observations,
        SelectionPolicy $policy,
        UtcTimestamp $now,
    ): InstanceRecord;
}
