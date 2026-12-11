<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Health;

use Gemvc\Mesh\Contracts\Identity\InstanceId;

/**
 * Record and read this node's observations. No scheduler is implied.
 * `current` returns the stored observation even when it is expired; callers use {@see HealthObservation::isFresh()}.
 */
interface HealthObserver
{
    public function observe(HealthObservation $observation): void;

    public function current(InstanceId $targetId): ?HealthObservation;
}
