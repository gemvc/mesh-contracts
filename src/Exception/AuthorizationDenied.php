<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Exception;

/** A verified subject did not satisfy the endpoint policy. This is not an authentication failure. */
class AuthorizationDenied extends MeshException
{
}
