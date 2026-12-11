<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Registry;

use Gemvc\Mesh\Contracts\Exception\NoSuitableInstanceException;
use Gemvc\Mesh\Contracts\Identity\ServiceId;

/**
 * Read a local or remote registry. Callers on the data path should prefer a verified cache
 * behind {@see \Gemvc\Mesh\Contracts\Discovery\ServiceResolver} so this method is not a per-request remote call.
 *
 * Consumers: discovery and aggregator capabilities.
 * Implementations: file bundle, Consul, etcd, Kubernetes. Consistency differs by implementation and is not promised here.
 *
 * @throws NoSuitableInstanceException when the service id is unknown
 */
interface RegistryReader
{
    public function lookup(ServiceId $serviceId): ServiceView;

    public function snapshot(): RegistrySnapshot;
}
