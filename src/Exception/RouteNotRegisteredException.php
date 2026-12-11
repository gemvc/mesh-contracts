<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Exception;

/** The logical route is absent from the signed service definition, or its policy denies the caller. */
class RouteNotRegisteredException extends MeshException
{
}
