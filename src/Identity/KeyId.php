<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Support\Identifier;

final readonly class KeyId
{
    public string $value;

    public function __construct(string $value)
    {
        $this->value = Identifier::assert($value, 'Key id');
    }
}
