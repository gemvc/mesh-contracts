<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Tests\Unit;

use Gemvc\Mesh\Contracts\Documentation\SchemaDocument;
use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\CredentialId;
use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Identity\KeyId;
use Gemvc\Mesh\Contracts\Identity\MembershipCredential;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\RevocationRecord;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Identity\SubjectKind;
use Gemvc\Mesh\Contracts\Manifest\EndpointDescriptor;
use Gemvc\Mesh\Contracts\Manifest\HttpMethod;
use Gemvc\Mesh\Contracts\Manifest\TransportKind;
use Gemvc\Mesh\Contracts\Node\CapabilitySet;
use Gemvc\Mesh\Contracts\Node\NodeCapability;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;
use Gemvc\Mesh\Contracts\Security\AuthRequirement;
use Gemvc\Mesh\Contracts\Security\AuthorizationPolicy;
use Gemvc\Mesh\Contracts\Security\RevocationObservation;
use Gemvc\Mesh\Contracts\Security\RevocationObservationKind;
use Gemvc\Mesh\Contracts\Security\Signature;
use Gemvc\Mesh\Contracts\Security\WorkloadAuthenticationContext;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;
use Gemvc\Mesh\Contracts\Transport\HeaderMap;
use Gemvc\Mesh\Contracts\Transport\InvocationRequest;
use PHPUnit\Framework\TestCase;

final class FoundationRefinementTest extends TestCase
{
    public function testMembershipCanAuthorizeAggregatorWithoutRegistry(): void
    {
        $credential = $this->credential(CapabilitySet::authorized([NodeCapability::Aggregator]));

        self::assertTrue($credential->authorizes(NodeCapability::Aggregator));
        self::assertFalse($credential->authorizes(NodeCapability::Registry));
        $effective = CapabilitySet::effective(
            [NodeCapability::Aggregator, NodeCapability::Registry],
            [NodeCapability::Aggregator, NodeCapability::Registry],
            $credential->authorizedCapabilities->capabilities,
        );
        self::assertTrue($effective->allows(NodeCapability::Aggregator));
        self::assertFalse($effective->allows(NodeCapability::Registry));
    }

    public function testConfigurationDoesNotGrantACapabilityTheMembershipOmits(): void
    {
        $effective = CapabilitySet::effective(
            [NodeCapability::Registry],
            [NodeCapability::Registry],
            CapabilitySet::authorized([])->capabilities,
        );

        self::assertFalse($effective->allows(NodeCapability::Registry));
    }

    public function testDuplicateAuthorizedCapabilityIsRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        CapabilitySet::authorized([NodeCapability::Business, NodeCapability::Business]);
    }

    public function testRevocationObservationsStayDistinct(): void
    {
        $at = UtcTimestamp::parse('2026-12-11T12:00:00Z');
        $until = UtcTimestamp::parse('2026-12-11T12:01:00Z');
        $record = new RevocationRecord('rev-1', SubjectKind::Instance, 'payment-1', $at);

        $absent = new RevocationObservation(RevocationObservationKind::Absent, $at, $until, null);
        $effective = new RevocationObservation(RevocationObservationKind::Effective, $at, $until, $record);
        $stale = new RevocationObservation(RevocationObservationKind::Stale, $until, $at, null);
        $unavailable = new RevocationObservation(RevocationObservationKind::Unavailable, $at, null, null);

        self::assertSame(RevocationObservationKind::Absent, $absent->kind);
        self::assertNull($absent->record);
        self::assertSame($record, $effective->record);
        self::assertSame(RevocationObservationKind::Stale, $stale->kind);
        self::assertNull($unavailable->freshUntil);
        self::assertNotSame($absent->kind, $stale->kind);
        self::assertNotSame($stale->kind, $unavailable->kind);
    }

    public function testVerifiedAbsenceCannotCarryARecord(): void
    {
        $this->expectException(InvalidContractException::class);
        $at = UtcTimestamp::parse('2026-12-11T12:00:00Z');
        new RevocationObservation(
            RevocationObservationKind::Absent,
            $at,
            UtcTimestamp::parse('2026-12-11T12:01:00Z'),
            new RevocationRecord('rev-1', SubjectKind::Instance, 'payment-1', $at),
        );
    }

    public function testWorkloadContextRequiresAnAudience(): void
    {
        $this->expectException(InvalidContractException::class);
        new WorkloadAuthenticationContext(
            new NetworkId('acme'),
            '',
            new ServiceId('payment'),
            UtcTimestamp::parse('2026-12-11T12:00:00Z'),
            null,
        );
    }

    public function testDetachedJwsKeepsTheEncodedSegmentSeparate(): void
    {
        $signature = $this->signature('RS256');

        self::assertStringContainsString('..', $signature->detachedJws);
        self::assertSame('c2ln', $signature->encodedSignature());
        self::assertStringNotContainsString('c2ln', explode('..', $signature->detachedJws, 2)[0]);
    }

    public function testDetachedJwsRejectsAMismatchedKeyId(): void
    {
        $this->expectException(InvalidContractException::class);
        $header = rtrim(strtr(base64_encode('{"alg":"RS256","kid":"other-key"}'), '+/', '-_'), '=');
        new Signature(new KeyId('pay-2026'), 'RS256', $header . '..c2ln');
    }

    public function testAttachedJwsIsRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        $header = rtrim(strtr(base64_encode('{"alg":"RS256","kid":"pay-2026"}'), '+/', '-_'), '=');
        new Signature(new KeyId('pay-2026'), 'RS256', $header . '.cGF5bG9hZA.c2ln');
    }

    public function testHeaderNamesAreCaseInsensitiveAndAreNotJoined(): void
    {
        $headers = new HeaderMap([
            ['Accept', 'application/json'],
            ['accept', 'application/xml'],
        ]);

        self::assertSame(['application/json', 'application/xml'], $headers->values('ACCEPT'));
        self::assertCount(2, $headers->entries);
    }

    public function testDeadlineRejectsNan(): void
    {
        $this->expectException(InvalidContractException::class);
        $this->invocation(NAN);
    }

    public function testDeadlineRejectsInfinity(): void
    {
        $this->expectException(InvalidContractException::class);
        $this->invocation(INF);
    }

    public function testEndpointSchemaAcceptsASupportedType(): void
    {
        $endpoint = new EndpointDescriptor(
            'invoice',
            'pay',
            HttpMethod::Post,
            TransportKind::Http,
            '/api/invoice/pay',
            new AuthorizationPolicy(AuthRequirement::User, ['invoice.pay']),
            '{"type":"object"}',
            '{"type":"string"}',
            false,
        );

        self::assertSame('invoice', $endpoint->apiService);
    }

    public function testEndpointSchemaRejectsAnUnsupportedType(): void
    {
        $this->expectException(InvalidContractException::class);
        new EndpointDescriptor(
            'invoice',
            'pay',
            HttpMethod::Post,
            TransportKind::Http,
            '/api/invoice/pay',
            new AuthorizationPolicy(AuthRequirement::User, ['invoice.pay']),
            '{"type":"date"}',
            '{"type":"string"}',
            false,
        );
    }

    public function testJsonSchemaDocumentRejectsAUnionType(): void
    {
        $this->expectException(InvalidContractException::class);
        new SchemaDocument('application/schema+json', '{"type":["string","null"]}');
    }

    private function credential(CapabilitySet $authorized): MembershipCredential
    {
        return new MembershipCredential(
            new CredentialId('cred-1'),
            new NetworkId('acme'),
            new ServiceId('payment'),
            new InstanceId('payment-1'),
            new KeyId('pay-2026'),
            new KeyId('issuer-2026'),
            $authorized,
            UtcTimestamp::parse('2026-12-11T12:00:00Z'),
            UtcTimestamp::parse('2026-12-12T12:00:00Z'),
        );
    }

    private function signature(string $algorithm): Signature
    {
        $header = rtrim(strtr(base64_encode('{"alg":"' . $algorithm . '","kid":"pay-2026"}'), '+/', '-_'), '=');

        return new Signature(new KeyId('pay-2026'), $algorithm, $header . '..c2ln');
    }

    private function invocation(float $deadline): InvocationRequest
    {
        return new InvocationRequest(
            new LogicalRoute(new ServiceId('payment'), 'invoice', 'pay', HttpMethod::Post),
            new HeaderMap([]),
            [],
            '{}',
            $deadline,
            null,
            null,
        );
    }
}
