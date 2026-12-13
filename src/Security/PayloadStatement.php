<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;
use Gemvc\Mesh\Contracts\Support\Identifier;

/**
 * Member-signed description of one command or event and its payload.
 *
 * Sign {@see canonicalJson()} with the existing detached signer. The application
 * bytes stay outside this JSON. A valid signature does not authorize a second
 * business execution; the idempotency key or event id still decides that.
 *
 * Membership assessment at the consumer's current time is not proof that the
 * producer was authorized when the statement was created. A producer-supplied
 * timestamp is not an input. Trusted publication-time evidence is a later design.
 * This statement does not include broker delivery tags, attempts, or routing keys.
 */
final readonly class PayloadStatement
{
    public string $digest;

    public string $contentType;

    public ?string $contentEncoding;

    public ?string $schemaRef;

    public function __construct(
        public string $transport,
        public string $envelopeId,
        public string $destination,
        public string $operation,
        public string $networkId,
        public string $producerId,
        public string $credentialId,
        public string $instanceId,
        ApplicationPayload $payload,
        public ?string $idempotencyKey = null,
        public ?int $eventSchemaVersion = null,
    ) {
        if ($transport === 'message') {
            if ($idempotencyKey === null) {
                throw new InvalidContractException('A command statement requires an idempotency key.');
            }
            Identifier::assert($idempotencyKey, 'Idempotency key');
            if ($eventSchemaVersion !== null) {
                throw new InvalidContractException('A command statement has no event schema version.');
            }
            if (preg_match('/^[a-z0-9][a-z0-9._-]{0,127}$/', $operation) !== 1) {
                throw new InvalidContractException('Command name is invalid.');
            }
        } elseif ($transport === 'event') {
            if ($idempotencyKey !== null) {
                throw new InvalidContractException('An event statement has no command idempotency key.');
            }
            if ($eventSchemaVersion === null || $eventSchemaVersion < 1) {
                throw new InvalidContractException('An event statement requires a schema version.');
            }
            if (preg_match('/^[a-z0-9]+(\.[a-z0-9]+){1,8}$/', $operation) !== 1) {
                throw new InvalidContractException('Event type must be dotted lowercase identifiers.');
            }
        } else {
            throw new InvalidContractException('Payload statement transport must be message or event.');
        }
        Identifier::assert($envelopeId, 'Envelope id');
        Identifier::assert($destination, 'Destination');
        Identifier::assert($networkId, 'Network id');
        Identifier::assert($producerId, 'Producer id');
        Identifier::assert($credentialId, 'Credential id');
        Identifier::assert($instanceId, 'Instance id');
        $this->digest = $payload->sha256();
        $this->contentType = $payload->contentType();
        $this->contentEncoding = $payload->contentEncoding;
        $this->schemaRef = $payload->schemaRef;
    }

    public function canonicalJson(): string
    {
        $encoded = json_encode([
            'content_encoding' => $this->contentEncoding,
            'content_type' => $this->contentType,
            'credential_id' => $this->credentialId,
            'destination' => $this->destination,
            'digest' => $this->digest,
            'envelope_id' => $this->envelopeId,
            'event_schema_version' => $this->eventSchemaVersion,
            'idempotency_key' => $this->idempotencyKey,
            'instance_id' => $this->instanceId,
            'network_id' => $this->networkId,
            'operation' => $this->operation,
            'producer_id' => $this->producerId,
            'schema_ref' => $this->schemaRef,
            'transport' => $this->transport,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $encoded;
    }

    public function matches(ApplicationPayload $payload): bool
    {
        return hash_equals($this->digest, $payload->sha256())
            && hash_equals($this->contentType, $payload->contentType())
            && $this->contentEncoding === $payload->contentEncoding
            && $this->schemaRef === $payload->schemaRef;
    }
}
