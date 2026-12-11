<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Exception;

/** No instance matched version, capability, health, and expiry together. */
class NoSuitableInstanceException extends MeshException
{
}
