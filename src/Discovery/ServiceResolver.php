<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Discovery;

use Gemvc\Mesh\Contracts\Exception\NoSuitableInstanceException;

/**
 * Logical service and endpoint resolution from verified local data.
 *
 * Consumers: synchronous invoker and aggregator capability.
 * Implementations: an in-process cache filled by synchronization. A remote lookup on every call violates this contract.
 *
 * @throws NoSuitableInstanceException when no instance is unexpired, compatible, capable, and selectable
 */
interface ServiceResolver
{
    public function resolve(ResolveQuery $query, string $apiService, string $apiMethod): ResolvedTarget;
}
