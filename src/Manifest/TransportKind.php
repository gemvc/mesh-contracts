<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Manifest;

/** Which family of adapter may carry the endpoint. HTTP, commands, and events stay distinct. */
enum TransportKind: string
{
    case Http = 'http';
    case Message = 'message';
    case Event = 'event';
}
