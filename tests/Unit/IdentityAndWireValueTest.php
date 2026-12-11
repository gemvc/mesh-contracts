<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Tests\Unit;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\CredentialId;
use Gemvc\Mesh\Contracts\Identity\Enrollment;
use Gemvc\Mesh\Contracts\Identity\EnrollmentResult;
use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Identity\KeyId;
use Gemvc\Mesh\Contracts\Identity\MembershipCredential;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Identity\TrustAnchor;
use Gemvc\Mesh\Contracts\Registry\InstanceRecord;
use Gemvc\Mesh\Contracts\Identity\Revision;
use Gemvc\Mesh\Contracts\Node\CapabilitySet;
use Gemvc\Mesh\Contracts\Security\Signature;
use Gemvc\Mesh\Contracts\Security\SignedDocument;
use Gemvc\Mesh\Contracts\Support\PublicMaterial;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;
use PHPUnit\Framework\TestCase;

final class IdentityAndWireValueTest extends TestCase
{
    public function testPrivateKeyMaterialIsRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        new PublicMaterial("-----BEGIN PRIVATE KEY-----\nABC\n-----END PRIVATE KEY-----");
    }

    public function testTrustAnchorKeepsOnlyPublicMaterial(): void
    {
        $anchor = new TrustAnchor(
            new KeyId('pay-2026'),
            'RS256',
            new PublicMaterial('-----BEGIN PUBLIC KEY-----abc-----END PUBLIC KEY-----'),
        );

        self::assertSame('RS256', $anchor->algorithm);
        self::assertStringNotContainsString('PRIVATE KEY', $anchor->publicKey->value);
    }

    public function testMembershipWindowMustMoveForward(): void
    {
        $this->expectException(InvalidContractException::class);
        $now = UtcTimestamp::parse('2026-12-11T12:00:00+00:00');
        new MembershipCredential(
            new CredentialId('cred-1'),
            new NetworkId('acme'),
            new ServiceId('payment'),
            new InstanceId('payment-1'),
            new KeyId('pay-2026'),
            new KeyId('issuer-2026'),
            CapabilitySet::authorized([]),
            $now,
            $now,
        );
    }


    public function testEnrollmentResultCarriesTheCredentialAndSignedDocument(): void
    {
        $now = UtcTimestamp::parse('2026-12-11T12:00:00Z');
        $later = UtcTimestamp::parse('2026-12-12T12:00:00Z');
        $credential = new MembershipCredential(
            new CredentialId('cred-1'),
            new NetworkId('acme'),
            new ServiceId('payment'),
            new InstanceId('payment-1'),
            new KeyId('member-2026'),
            new KeyId('issuer-2026'),
            CapabilitySet::authorized([]),
            $now,
            $later,
        );
        $header = rtrim(strtr(base64_encode('{"alg":"RS256","kid":"issuer-2026"}'), '+/', '-_'), '=');
        $document = new SignedDocument('{"a":1}', new Signature(new KeyId('issuer-2026'), 'RS256', $header . '..c2ln'), 1);
        $result = new EnrollmentResult($credential, $document);
        $methods = array_map(
            static fn (\ReflectionMethod $method): string => $method->getName(),
            (new \ReflectionClass($result))->getMethods(\ReflectionMethod::IS_PUBLIC),
        );

        self::assertSame($credential, $result->credential);
        self::assertSame($document, $result->document);
        self::assertNotContains('verify', $methods);
        self::assertSame(1, $result->document->schemaVersion);
    }

    public function testEnrollmentMethodsReturnTheSignedResult(): void
    {
        foreach (['enroll', 'renew'] as $name) {
            $return = (new \ReflectionMethod(Enrollment::class, $name))->getReturnType();
            self::assertInstanceOf(\ReflectionNamedType::class, $return);
            self::assertSame(EnrollmentResult::class, $return->getName());
        }
    }

    public function testNonUtcTimestampIsRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        new UtcTimestamp(new \DateTimeImmutable('2026-12-11T12:00:00+02:00'));
    }

    public function testSignedDocumentDoesNotExposeAVerifyMethod(): void
    {
        $header = rtrim(strtr(base64_encode('{"alg":"RS256","kid":"pay-2026"}'), '+/', '-_'), '=');
        $document = new SignedDocument('{"a":1}', new Signature(new KeyId('pay-2026'), 'RS256', $header . '..c2ln'), 1);
        $methods = array_map(
            static fn (\ReflectionMethod $method): string => $method->getName(),
            (new \ReflectionClass($document))->getMethods(\ReflectionMethod::IS_PUBLIC),
        );

        self::assertNotContains('verify', $methods);
        self::assertSame(1, $document->schemaVersion);
    }

    public function testSignedDocumentRejectsASecondEnvelopeVersion(): void
    {
        $this->expectException(InvalidContractException::class);
        $header = rtrim(strtr(base64_encode('{"alg":"RS256","kid":"pay-2026"}'), '+/', '-_'), '=');
        new SignedDocument('{"a":1}', new Signature(new KeyId('pay-2026'), 'RS256', $header . '..c2ln'), 2);
    }

    public function testInstanceUrlRejectsUserinfo(): void
    {
        $this->expectException(InvalidContractException::class);
        new InstanceRecord(
            new ServiceId('payment'),
            new InstanceId('payment-1'),
            new Revision(1),
            'https://user:secret@payment.internal',
            UtcTimestamp::parse('2026-12-11T18:00:00Z'),
        );
    }

    public function testIdentifierRejectsUppercase(): void
    {
        $this->expectException(InvalidContractException::class);
        new ServiceId('Payment');
    }
}
