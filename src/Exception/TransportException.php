<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Exception;

/**
 * No downstream response exists (connection failure, timeout, or reset).
 * An HTTP 4xx or 5xx body is an {@see \Gemvc\Mesh\Contracts\Transport\InvocationResponse}, not this exception.
 */
class TransportException extends MeshException
{
}
