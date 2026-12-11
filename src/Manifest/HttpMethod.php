<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Manifest;

enum HttpMethod: string
{
    case Get = 'GET';
    case Post = 'POST';
    case Put = 'PUT';
    case Patch = 'PATCH';
    case Delete = 'DELETE';
}
