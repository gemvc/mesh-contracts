<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Exception;

/** A registry change could not be classified as applied, duplicate, or stale. */
class SyncStateException extends MeshException
{
}
