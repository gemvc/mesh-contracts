<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

enum AuthRequirement: string
{
    case Public = 'public';
    case User = 'user';
    case Workload = 'workload';
    case UserAndWorkload = 'user_and_workload';
}
