<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Synchronization;

use Gemvc\Mesh\Contracts\Exception\SyncStateException;
use Gemvc\Mesh\Contracts\Registry\RegistrySnapshot;

/**
 * Apply a signed change or a signed snapshot to local state.
 *
 * Consumers: the synchronization capability.
 * Implementations: file reload, Consul watch, etcd watch. They do not run an election.
 * Two implementations may not offer the same freshness. Callers read {@see SyncDisposition} and do not assume a quorum.
 *
 * @throws SyncStateException when the change cannot be classified
 */
interface RegistrySynchronizer
{
    public function apply(RegistryChange $change): SyncResult;

    public function applySnapshot(RegistrySnapshot $snapshot): SyncResult;
}
