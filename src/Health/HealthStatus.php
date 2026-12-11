<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Health;

enum HealthStatus: string
{
    case Ready = 'ready';
    case NotReady = 'not_ready';
    case Unknown = 'unknown';
}
