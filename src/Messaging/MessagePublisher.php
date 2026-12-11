<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Messaging;

use Gemvc\Mesh\Contracts\Exception\TransportException;

/**
 * Publish a command. Implementations map this onto RabbitMQ or another queue.
 *
 * @throws TransportException when the broker does not accept the message
 */
interface MessagePublisher
{
    public function publish(Message $message): PublishReceipt;
}
