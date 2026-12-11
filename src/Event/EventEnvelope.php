<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Event;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Observability\TraceContext;
use Gemvc\Mesh\Contracts\Support\Identifier;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * A fact other nodes may replay. This is not a {@see \Gemvc\Mesh\Contracts\Messaging\Message}.
 * Ordering applies to `orderingKey` when the adapter has partitions. It is not global.
 */
final readonly class EventEnvelope
{
    public function __construct(
        public string $eventId,
        public string $eventType,
        public int $schemaVersion,
        public ?string $orderingKey,
        public UtcTimestamp $occurredAt,
        public string $bodyJson,
        public ?TraceContext $trace,
    ) {
        Identifier::assert($eventId, 'Event id');
        if (preg_match('/^[a-z0-9]+(\.[a-z0-9]+){1,8}$/', $eventType) !== 1) {
            throw new InvalidContractException('Event type must be dotted lowercase identifiers, such as sales.order.completed.');
        }
        if ($schemaVersion < 1) {
            throw new InvalidContractException('Event schema version starts at 1.');
        }
        if ($orderingKey !== null) {
            Identifier::assert($orderingKey, 'Ordering key');
        }
        json_decode($bodyJson, true, 64);
        if ($bodyJson === '' || json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidContractException('Event body must be JSON.');
        }
    }
}
