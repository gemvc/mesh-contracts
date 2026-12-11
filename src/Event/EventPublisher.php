<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Event;

use Gemvc\Mesh\Contracts\Exception\TransportException;
use Gemvc\Mesh\Contracts\Messaging\PublishReceipt;

/**
 * Publish a fact to a log. Not a command publisher.
 *
 * @throws TransportException when the log does not accept the event
 */
interface EventPublisher
{
    public function publish(EventEnvelope $event): PublishReceipt;
}
