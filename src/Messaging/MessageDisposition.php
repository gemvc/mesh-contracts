<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Messaging;

enum MessageDisposition: string
{
    case Acknowledge = 'acknowledge';
    case Retry = 'retry';
    case Reject = 'reject';
}
