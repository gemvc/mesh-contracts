<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Exception;

/** A nonce or request id was already accepted inside the implementation's replay window. */
class ReplayRejectedException extends MeshException
{
}
