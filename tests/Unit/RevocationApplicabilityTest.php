<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Tests\Unit;

use Gemvc\Mesh\Contracts\Identity\CredentialId;
use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Identity\KeyId;
use Gemvc\Mesh\Contracts\Identity\MembershipCredential;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\RevocationRecord;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Identity\SubjectKind;
use Gemvc\Mesh\Contracts\Node\CapabilitySet;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;
use PHPUnit\Framework\TestCase;

final class RevocationApplicabilityTest extends TestCase
{
    public function testSubjectKindsApplyOnlyToTheNamedCredentialInstanceOrService(): void
    {
        $credential = $this->credential();
        $at = UtcTimestamp::parse('2026-12-11T12:00:00Z');

        self::assertTrue((new RevocationRecord('rev-1', SubjectKind::Credential, 'cred-1', $at))->appliesTo($credential));
        self::assertTrue((new RevocationRecord('rev-2', SubjectKind::Instance, 'payment-1', $at))->appliesTo($credential));
        self::assertTrue((new RevocationRecord('rev-3', SubjectKind::Service, 'payment', $at))->appliesTo($credential));
        self::assertFalse((new RevocationRecord('rev-4', SubjectKind::Credential, 'cred-2', $at))->appliesTo($credential));
        self::assertFalse((new RevocationRecord('rev-5', SubjectKind::Instance, 'payment-2', $at))->appliesTo($credential));
        self::assertFalse((new RevocationRecord('rev-6', SubjectKind::Service, 'billing', $at))->appliesTo($credential));
        self::assertNotSame($credential->publicKeyId->value, $credential->issuerKeyId->value);
    }

    private function credential(): MembershipCredential
    {
        return new MembershipCredential(
            new CredentialId('cred-1'),
            new NetworkId('acme'),
            new ServiceId('payment'),
            new InstanceId('payment-1'),
            new KeyId('member-2026'),
            new KeyId('issuer-2026'),
            CapabilitySet::authorized([]),
            UtcTimestamp::parse('2026-12-11T12:00:00Z'),
            UtcTimestamp::parse('2026-12-12T12:00:00Z'),
        );
    }
}
