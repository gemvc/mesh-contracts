<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Node;

use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\NodeId;
use Gemvc\Mesh\Contracts\Identity\ServiceId;

/**
 * Who the process is. Capabilities are not part of identity.
 * Business endpoints are optional; a registry node still has a service id.
 */
final readonly class NodeIdentity
{
    public function __construct(
        public NetworkId $networkId,
        public ServiceId $serviceId,
        public NodeId $nodeId,
        public InstanceId $instanceId,
    ) {
    }
}
