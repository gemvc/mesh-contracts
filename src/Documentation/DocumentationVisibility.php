<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

/**
 * How a service classifies its own documentation resource.
 * Workload is the default. Public is an explicit publication choice.
 * This is not {@see \Gemvc\Mesh\Contracts\Security\AuthRequirement} and it does not authorize retrieval.
 */
enum DocumentationVisibility: string
{
    case Workload = 'workload';
    case Public = 'public';
}
