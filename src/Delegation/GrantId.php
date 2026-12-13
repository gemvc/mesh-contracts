<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Support\Identifier;

/** Identifier of one issuer-signed delegator grant. It is not a membership credential id. */
final readonly class GrantId
{
    public string $value;

    public function __construct(string $value)
    {
        $this->value = Identifier::assert($value, 'Grant id');
    }
}
