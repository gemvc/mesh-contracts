<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Tests\Unit;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Manifest\HttpMethod;
use Gemvc\Mesh\Contracts\Messaging\DeliveryGuarantee;
use Gemvc\Mesh\Contracts\Messaging\Message;
use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;
use Gemvc\Mesh\Contracts\Synchronization\SyncDisposition;
use Gemvc\Mesh\Contracts\Synchronization\SyncResult;
use Gemvc\Mesh\Contracts\Identity\Revision;
use Gemvc\Mesh\Contracts\Transport\HeaderMap;
use Gemvc\Mesh\Contracts\Transport\InvocationRequest;
use Gemvc\Mesh\Contracts\Transport\InvocationResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InvocationAndMessageTest extends TestCase
{
    #[DataProvider('downstreamStatuses')]
    public function testDownstreamErrorsRemainResponses(int $status): void
    {
        $response = new InvocationResponse($status, new HeaderMap([]), new ApplicationPayload('{"error":"no"}'));

        self::assertSame($status, $response->status);
        self::assertTrue($response->isDownstreamError());
        self::assertInstanceOf(InvocationResponse::class, $response);
    }

    /** @return list<array{int}> */
    public static function downstreamStatuses(): array
    {
        return [[400], [401], [403], [404], [422], [500]];
    }

    public function testHopByHopHeaderIsRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        new HeaderMap([['Connection', 'close']]);
    }

    public function testLogicalRouteUsesThreeSegments(): void
    {
        $route = new LogicalRoute(new ServiceId('payment'), 'invoice', 'pay', HttpMethod::Post);

        self::assertSame('payment', $route->serviceId->value);
        self::assertSame('invoice', $route->apiService);
        self::assertSame('pay', $route->apiMethod);
    }

    public function testInvocationCarriesTheLogicalRouteWithoutATargetUrl(): void
    {
        $request = new InvocationRequest(
            new LogicalRoute(new ServiceId('payment'), 'invoice', 'pay', HttpMethod::Post),
            new HeaderMap([['Accept', 'application/json']]),
            [],
            new ApplicationPayload('{"invoice_id":12345}', 'application/json'),
            2.0,
            null,
            null,
        );

        $properties = array_map(
            static fn (\ReflectionProperty $property): string => $property->getName(),
            (new \ReflectionClass($request))->getProperties(),
        );

        self::assertNotContains('url', $properties);
        self::assertNotContains('baseUrl', $properties);
    }

    public function testCommandRequiresAnIdempotencyKey(): void
    {
        $this->expectException(InvalidContractException::class);
        new Message(
            'msg-1',
            null,
            new ServiceId('email'),
            'notification.send',
            new ApplicationPayload('{}', 'application/json'),
            '',
            1,
            DeliveryGuarantee::AtLeastOnce,
            null,
        );
    }

    public function testConflictResultRequiresTwoRevisions(): void
    {
        $this->expectException(InvalidContractException::class);
        new SyncResult(SyncDisposition::Conflict, new Revision(2), null);
    }

    public function testAppliedResultRejectsASecondRevision(): void
    {
        $this->expectException(InvalidContractException::class);
        new SyncResult(SyncDisposition::Applied, new Revision(2), new Revision(2));
    }
}
