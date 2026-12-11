<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Routing;

use Gemvc\Mesh\Contracts\Discovery\ResolvedTarget;

/**
 * The only forward target a route may produce. There is no caller-supplied URL on this type.
 */
final readonly class RoutingDecision
{
    public function __construct(public ResolvedTarget $target)
    {
    }
}
