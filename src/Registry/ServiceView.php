<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Registry;

use Gemvc\Mesh\Contracts\Manifest\ServiceDefinition;

/**
 * Verified definition plus current instance records for one service.
 * Implementations return this only after signature checks. A raw snapshot is not a view.
 *
 * @param list<InstanceRecord> $instances
 */
final readonly class ServiceView
{
    /** @param list<InstanceRecord> $instances */
    public function __construct(
        public ServiceDefinition $definition,
        public array $instances,
    ) {
    }
}
