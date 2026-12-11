<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Event;

/**
 * Consumer progress and replay. `seek` is how a node replays. It does not rewrite history.
 *
 * Consumers: event-consumption capability.
 * Implementations: Kafka consumer groups or another log. A queue without replay is not an implementation.
 */
interface EventCursor
{
    public function position(): ConsumerOffset;

    public function commit(ConsumerOffset $offset): void;

    public function seek(ConsumerOffset $offset): void;
}
