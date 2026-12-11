<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Support\Identifier;

/** Stable name of a mesh participant across process restarts. */
final readonly class NodeId
{
    public string $value;

    public function __construct(string $value)
    {
        $this->value = Identifier::assert($value, 'Node id');
    }
}
