<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Support\Identifier;

/**
 * Logical service name. This is the first segment of `/{service}/{api}/{method}`.
 * A node may carry a service id and still publish no business endpoints.
 */
final readonly class ServiceId
{
    public string $value;

    public function __construct(string $value)
    {
        $this->value = Identifier::assert($value, 'Service id');
    }
}
