<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Event;

/**
 * Handle one delivered fact. Returning without error means the handler accepted it.
 * Offset commit is {@see EventCursor}, so handling and progress stay separate.
 * Delivery is at-least-once unless a specific adapter documents a stronger mechanism.
 * This interface does not promise exactly-once business execution.
 */
interface EventHandler
{
    public function handle(EventEnvelope $event): void;
}
