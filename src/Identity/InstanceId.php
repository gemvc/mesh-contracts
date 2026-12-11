<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Support\Identifier;

/** One running process of a node. A new process uses a new instance id. */
final readonly class InstanceId
{
    public string $value;

    public function __construct(string $value)
    {
        $this->value = Identifier::assert($value, 'Instance id');
    }
}
