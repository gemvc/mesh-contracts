<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Health;

/** How to pick among fresh, ready instances. This is not a cluster load balancer. */
enum SelectionPolicy: string
{
    case FirstReady = 'first_ready';
    case LowestDefinitionRevision = 'lowest_definition_revision';
}
