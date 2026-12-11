<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Messaging;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Observability\TraceContext;
use Gemvc\Mesh\Contracts\Support\Identifier;

/**
 * Command envelope. Broker-specific types (AMQP exchange, Kafka topic) are not fields.
 * `idempotencyKey` is required because at-least-once delivery can repeat the command.
 */
final readonly class Message
{
    public function __construct(
        public string $messageId,
        public ?string $correlationId,
        public ServiceId $targetService,
        public string $commandName,
        public string $bodyJson,
        public string $idempotencyKey,
        public int $attempt,
        public DeliveryGuarantee $guarantee,
        public ?TraceContext $trace,
    ) {
        Identifier::assert($messageId, 'Message id');
        if ($correlationId !== null) {
            Identifier::assert($correlationId, 'Correlation id');
        }
        if (preg_match('/^[a-z0-9][a-z0-9._-]{0,127}$/', $commandName) !== 1) {
            throw new InvalidContractException('Command name is invalid.');
        }
        Identifier::assert($idempotencyKey, 'Idempotency key');
        if ($attempt < 1 || $attempt > 100) {
            throw new InvalidContractException('Message attempt must be from 1 to 100.');
        }
        json_decode($bodyJson, true, 64);
        if ($bodyJson === '' || json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidContractException('Message body must be JSON.');
        }
    }
}
