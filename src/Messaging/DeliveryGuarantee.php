<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Messaging;

/**
 * What the transport may promise. Exactly-once business execution is not a value of this enum.
 */
enum DeliveryGuarantee: string
{
    case AtMostOnce = 'at_most_once';
    case AtLeastOnce = 'at_least_once';
}
