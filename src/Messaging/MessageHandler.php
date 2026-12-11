<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Messaging;

/**
 * Consume one command. Acknowledge only after the business write commits.
 * Retry and Reject are instructions to the adapter, which maps them onto broker nack or dead-letter behavior.
 */
interface MessageHandler
{
    public function handle(Message $message): MessageDisposition;
}
