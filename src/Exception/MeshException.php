<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Exception;

/**
 * Base for contract failures. Infrastructure adapters catch this type at their boundary.
 */
class MeshException extends \RuntimeException
{
}
