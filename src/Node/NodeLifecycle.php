<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Node;

/** Coarse lifecycle. Transitions are an implementation concern; this enum only names the states. */
enum NodeLifecycle: string
{
    case Joining = 'joining';
    case Active = 'active';
    case Draining = 'draining';
    case Left = 'left';
}
