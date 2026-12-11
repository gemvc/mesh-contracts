<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Node;

/** Identity, lifecycle, and the already-intersected capability set. */
final readonly class NodeDescription
{
    public function __construct(
        public NodeIdentity $identity,
        public NodeLifecycle $lifecycle,
        public CapabilitySet $effectiveCapabilities,
    ) {
    }
}
