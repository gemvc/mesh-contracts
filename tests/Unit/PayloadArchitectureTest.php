<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Tests\Unit;

use Gemvc\Mesh\Contracts\Event\EventEnvelope;
use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\Revision;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Identity\TrustAnchor;
use Gemvc\Mesh\Contracts\Manifest\EventEndpoint;
use Gemvc\Mesh\Contracts\Manifest\HttpMethod;
use Gemvc\Mesh\Contracts\Manifest\MessageEndpoint;
use Gemvc\Mesh\Contracts\Manifest\OperationRef;
use Gemvc\Mesh\Contracts\Manifest\ServiceDefinition;
use Gemvc\Mesh\Contracts\Manifest\TransportKind;
use Gemvc\Mesh\Contracts\Messaging\DeliveryGuarantee;
use Gemvc\Mesh\Contracts\Messaging\Message;
use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;
use Gemvc\Mesh\Contracts\Security\AuthRequirement;
use Gemvc\Mesh\Contracts\Security\AuthorizationPolicy;
use Gemvc\Mesh\Contracts\Security\CanonicalBinding;
use Gemvc\Mesh\Contracts\Security\PayloadStatement;
use Gemvc\Mesh\Contracts\Support\PublicMaterial;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;
use Gemvc\Mesh\Contracts\Transport\HeaderMap;
use Gemvc\Mesh\Contracts\Transport\InvocationRequest;
use Gemvc\Mesh\Contracts\Transport\InvocationResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PayloadArchitectureTest extends TestCase
{
    #[DataProvider('samples')]
    public function testTheSameBytesTravelOnEveryContract(string $bytes, string $mediaType): void
    {
        $payload = new ApplicationPayload($bytes, $mediaType);
        $request = new InvocationRequest(
            new LogicalRoute(new ServiceId('payment'), 'invoice', 'pay', HttpMethod::Post),
            new HeaderMap([]),
            [],
            $payload,
            1.0,
            null,
            null,
        );
        $response = new InvocationResponse(200, new HeaderMap([]), $payload);
        $message = new Message(
            'msg-1',
            null,
            new ServiceId('ledger'),
            'invoice.record',
            $payload,
            'once-1',
            1,
            DeliveryGuarantee::AtLeastOnce,
            null,
        );
        $event = new EventEnvelope(
            'evt-1',
            'sales.order.completed',
            1,
            null,
            UtcTimestamp::parse('2026-12-13T12:00:00Z'),
            $payload,
            null,
        );

        self::assertSame($bytes, $request->payload->bytes);
        self::assertSame($bytes, $response->payload->bytes);
        self::assertSame($bytes, $message->payload->bytes);
        self::assertSame($bytes, $event->payload->bytes);
        self::assertSame(strlen($bytes), $payload->size());
        self::assertSame(hash('sha256', $bytes), $payload->sha256());
        self::assertSame($mediaType, $payload->mediaType);
    }

    /** @return list<array{string, string}> */
    public static function samples(): array
    {
        return [
            ['{"amount":"10"}', 'application/json'],
            ["user:\n  name: ada\n", 'application/toon'],
            ['<invoice id="1"/>', 'application/xml'],
            ['plain text', 'text/plain'],
            ['', 'application/octet-stream'],
            ["\x00\x01\xFF binary", 'application/octet-stream'],
            ["\xFF\xFE\xFD", 'application/octet-stream'],
        ];
    }

    public function testDefaultMediaTypeAndMultipartParametersAreCanonical(): void
    {
        $payload = new ApplicationPayload('body', 'Multipart/Form-Data', [
            'Boundary' => '----=_Part_001',
            'charset' => 'UTF-8',
        ]);

        self::assertSame('multipart/form-data', $payload->mediaType);
        self::assertSame('----=_Part_001', $payload->parameters['boundary']);
        self::assertSame('UTF-8', $payload->parameters['charset']);
        self::assertSame(
            'multipart/form-data; boundary="----=_Part_001"; charset=UTF-8',
            $payload->contentType(),
        );
        self::assertSame('application/octet-stream', (new ApplicationPayload(''))->mediaType);
    }

    public function testControlCharactersInMetadataAreRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        new ApplicationPayload('body', "text/plain\r\nX-Injected: yes");
    }

    public function testDuplicateAndInjectedParametersFailClosed(): void
    {
        $this->expectException(InvalidContractException::class);
        new ApplicationPayload('body', 'multipart/form-data', [
            'boundary' => 'one',
            'Boundary' => 'two',
        ]);
    }

    public function testContentTypeHeaderCannotDuplicateThePayload(): void
    {
        $this->expectException(InvalidContractException::class);
        new InvocationRequest(
            new LogicalRoute(new ServiceId('payment'), 'invoice', 'pay', HttpMethod::Post),
            new HeaderMap([['Content-Type', 'text/plain']]),
            [],
            new ApplicationPayload('body', 'application/json'),
            1.0,
            null,
            null,
        );
    }

    public function testHttpLimitsStayOnTheTransportTypes(): void
    {
        $overRequest = new ApplicationPayload(str_repeat('a', 1048577));
        $overResponse = new ApplicationPayload(str_repeat('b', 5242881));
        try {
            new InvocationRequest(
                new LogicalRoute(new ServiceId('payment'), 'invoice', 'pay', HttpMethod::Post),
                new HeaderMap([]),
                [],
                $overRequest,
                1.0,
                null,
                null,
            );
            self::fail('The request limit was not enforced.');
        } catch (InvalidContractException $exception) {
            self::assertStringContainsString('1 MiB', $exception->getMessage());
        }
        $this->expectException(InvalidContractException::class);
        new InvocationResponse(200, new HeaderMap([]), $overResponse);
    }

    public function testBindingDomainsAndVersionsStayApart(): void
    {
        $payload = new ApplicationPayload('{"ok":true}', 'application/json');
        $fields = [
            'payment',
            'invoice.pay',
            $payload->sha256(),
            $payload->contentType(),
            $payload->contentEncoding ?? '',
        ];
        $http = CanonicalBinding::digest('http', $fields);
        $message = CanonicalBinding::digest('message', $fields);
        $changed = CanonicalBinding::digest('http', [
            'payment',
            'invoice.pay',
            $payload->sha256(),
            'text/plain',
            '',
        ]);

        self::assertNotSame($http, $message);
        self::assertNotSame($http, $changed);
        self::assertSame($http, CanonicalBinding::digest('http', $fields));
        CanonicalBinding::assertVersion2($http);
        $this->expectException(InvalidContractException::class);
        CanonicalBinding::assertVersion2('v1|POST|payment|/pay|' . str_repeat('ab', 32) . '|' . str_repeat('cd', 32));
    }

    public function testStatementCoversEnvelopeIdentityAndRejectsTampering(): void
    {
        $payload = new ApplicationPayload('<invoice/>', 'application/xml', ['charset' => 'UTF-8'], 'gzip', 'schema://invoice');
        $statement = $this->statement($payload, 'msg-1', 'once-1');
        $renamed = $this->statement($payload, 'msg-2', 'once-1');
        $replayed = $this->statement($payload, 'msg-1', 'once-2');
        $otherBytes = new ApplicationPayload('<invoice id="2"/>', 'application/xml', ['charset' => 'UTF-8'], 'gzip', 'schema://invoice');
        $otherType = new ApplicationPayload('<invoice/>', 'text/plain', ['charset' => 'UTF-8'], 'gzip', 'schema://invoice');

        self::assertTrue($statement->matches($payload));
        $otherEncoding = new ApplicationPayload('<invoice/>', 'application/xml', ['charset' => 'UTF-8'], null, 'schema://invoice');
        self::assertFalse($statement->matches($otherBytes));
        self::assertFalse($statement->matches($otherType));
        self::assertFalse($statement->matches($otherEncoding));
        self::assertNotSame($statement->canonicalJson(), $renamed->canonicalJson());
        self::assertNotSame($statement->canonicalJson(), $replayed->canonicalJson());
        self::assertStringContainsString('"envelope_id":"msg-1"', $statement->canonicalJson());
        self::assertStringContainsString('"idempotency_key":"once-1"', $statement->canonicalJson());
        self::assertStringNotContainsString('occurred_at', $statement->canonicalJson());
        self::assertStringNotContainsString('attempt', $statement->canonicalJson());
    }

    public function testMessageServiceDoesNotRequireAnHttpEndpoint(): void
    {
        $operation = new OperationRef('invoice', 'record', new AuthorizationPolicy(AuthRequirement::Workload, ['invoice.record']), true);
        $definition = new ServiceDefinition(
            2,
            new NetworkId('acme'),
            new ServiceId('ledger'),
            '2026.1',
            new Revision(1),
            UtcTimestamp::parse('2026-12-13T00:00:00Z'),
            UtcTimestamp::parse('2026-12-14T00:00:00Z'),
            [TransportKind::Message, TransportKind::Event],
            [],
            [new MessageEndpoint($operation, 'invoice.record')],
            [new EventEndpoint(
                new OperationRef('invoice', 'completed', new AuthorizationPolicy(AuthRequirement::Workload, ['invoice.read']), true),
                'sales.order.completed',
            )],
            [new TrustAnchor(new \Gemvc\Mesh\Contracts\Identity\KeyId('issuer-1'), 'RS256', new PublicMaterial("-----BEGIN PUBLIC KEY-----\nMIIB\n-----END PUBLIC KEY-----\n"))],
        );

        self::assertNotNull($definition->findMessage('invoice.record'));
        self::assertNotNull($definition->findEvent('sales.order.completed'));
        self::assertNull($definition->findHttp('invoice', 'record', HttpMethod::Post));
    }

    public function testManifestVersion1IsRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        new ServiceDefinition(
            1,
            new NetworkId('acme'),
            new ServiceId('ledger'),
            '2026.1',
            new Revision(1),
            UtcTimestamp::parse('2026-12-13T00:00:00Z'),
            UtcTimestamp::parse('2026-12-14T00:00:00Z'),
            [TransportKind::Http],
            [],
            [],
            [],
            [new TrustAnchor(new \Gemvc\Mesh\Contracts\Identity\KeyId('issuer-1'), 'RS256', new PublicMaterial("-----BEGIN PUBLIC KEY-----\nMIIB\n-----END PUBLIC KEY-----\n"))],
        );
    }

    public function testDuplicateCommandIsRejected(): void
    {
        $operation = new OperationRef('invoice', 'record', new AuthorizationPolicy(AuthRequirement::Workload, ['invoice.record']), true);
        $this->expectException(InvalidContractException::class);
        new ServiceDefinition(
            2,
            new NetworkId('acme'),
            new ServiceId('ledger'),
            '2026.1',
            new Revision(1),
            UtcTimestamp::parse('2026-12-13T00:00:00Z'),
            UtcTimestamp::parse('2026-12-14T00:00:00Z'),
            [TransportKind::Message],
            [],
            [
                new MessageEndpoint($operation, 'invoice.record'),
                new MessageEndpoint(
                    new OperationRef('invoice', 'store', new AuthorizationPolicy(AuthRequirement::Workload, ['invoice.record']), true),
                    'invoice.record',
                ),
            ],
            [],
            [new TrustAnchor(new \Gemvc\Mesh\Contracts\Identity\KeyId('issuer-1'), 'RS256', new PublicMaterial("-----BEGIN PUBLIC KEY-----\nMIIB\n-----END PUBLIC KEY-----\n"))],
        );
    }

    private function statement(ApplicationPayload $payload, string $envelopeId, string $idempotencyKey): PayloadStatement
    {
        return new PayloadStatement(
            'message',
            $envelopeId,
            'ledger',
            'invoice.record',
            'acme',
            'payment',
            'cred-1',
            'payment-1',
            $payload,
            $idempotencyKey,
            null,
        );
    }
}
