<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/** Monotonic registry or manifest revision. Zero is a valid empty-registry revision. */
final readonly class Revision
{
    public function __construct(public int $value)
    {
        if ($value < 0) {
            throw new InvalidContractException('Revision must be zero or greater.');
        }
    }

    public function isNewerThan(self $other): bool
    {
        return $this->value > $other->value;
    }
}
