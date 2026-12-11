<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Support;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Shared lexical rules for mesh identifiers. Distinct value objects wrap this so types cannot be mixed.
 */
final class Identifier
{
    public static function assert(string $value, string $label): string
    {
        if (preg_match('/^[a-z0-9][a-z0-9._-]{0,127}$/', $value) !== 1) {
            throw new InvalidContractException($label . ' must match [a-z0-9][a-z0-9._-]{0,127}.');
        }

        return $value;
    }
}
