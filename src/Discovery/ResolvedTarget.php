<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Discovery;

use Gemvc\Mesh\Contracts\Manifest\EndpointDescriptor;
use Gemvc\Mesh\Contracts\Registry\InstanceRecord;

/** One chosen instance and one published endpoint. The base URL is the instance record, never caller input. */
final readonly class ResolvedTarget
{
    public function __construct(
        public InstanceRecord $instance,
        public EndpointDescriptor $endpoint,
    ) {
    }
}
