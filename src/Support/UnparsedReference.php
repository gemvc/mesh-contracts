<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Support;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/** A schema reference stored as text. This type does not fetch or parse it. */
final class UnparsedReference
{
    public static function optional(?string $value, string $label): ?string
    {
        if ($value === null) {
            return null;
        }
        if (preg_match('/^[^\s\x00-\x1F\x7F]{1,256}$/', $value) !== 1) {
            throw new InvalidContractException($label . ' must be 1 to 256 characters without whitespace or control characters.');
        }

        return $value;
    }
}
