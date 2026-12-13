<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Tests\Unit;

use Gemvc\Mesh\Contracts\Delegation\DelegationAuthorityPolicy;
use Gemvc\Mesh\Contracts\Delegation\DelegationBinding;
use Gemvc\Mesh\Contracts\Delegation\DelegationBindingProfile;
use Gemvc\Mesh\Contracts\Delegation\DelegationVerificationContext;
use Gemvc\Mesh\Contracts\Delegation\DelegatorGrant;
use Gemvc\Mesh\Contracts\Delegation\DelegatorGrantRevoke;
use Gemvc\Mesh\Contracts\Delegation\GrantId;
use Gemvc\Mesh\Contracts\Delegation\GrantRevocationObservation;
use Gemvc\Mesh\Contracts\Delegation\GrantRevocationObservationKind;
use Gemvc\Mesh\Contracts\Delegation\RolePermissionMap;
use Gemvc\Mesh\Contracts\Delegation\TenantRestriction;
use Gemvc\Mesh\Contracts\Delegation\UserAuthenticationPolicy;
use Gemvc\Mesh\Contracts\Delegation\UserDelegationClaims;
use Gemvc\Mesh\Contracts\Delegation\VerifiedUserDelegation;
use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\CredentialId;
use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Identity\KeyId;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Security\CanonicalBinding;
use Gemvc\Mesh\Contracts\Security\DelegatedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedWorkloadContext;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;
use PHPUnit\Framework\TestCase;

final class DelegationContractTest extends TestCase
{
    public function testGrantRejectsMemberKeyAsIssuer(): void
    {
        $this->expectException(InvalidContractException::class);
        $this->grant(issuer: 'member-1', member: 'member-1');
    }

    public function testEmptyDestinationAllowlistAuthorizesNothing(): void
    {
        $grant = $this->grant(destinations: []);

        self::assertFalse($grant->authorizesDestination(new ServiceId('sales')));
        self::assertSame([], $grant->allowedDestinationServices);
    }

    public function testEmptyOperationAllowlistAuthorizesNothing(): void
    {
        $grant = $this->grant(operations: []);

        self::assertFalse($grant->authorizesOperation('Sales', 'createOrder'));
    }

    public function testAbsentTenantForbidsStatementTenant(): void
    {
        $grant = $this->grant();

        self::assertTrue($grant->tenant->accepts(null));
        self::assertFalse($grant->tenant->accepts('acme'));
    }

    public function testExactTenantDoesNotAuthorizeOtherTenants(): void
    {
        $grant = $this->grant(tenant: TenantRestriction::exact('acme'));

        self::assertTrue($grant->tenant->accepts('acme'));
        self::assertFalse($grant->tenant->accepts('other'));
        self::assertFalse($grant->tenant->accepts(null));
    }

    public function testHopLimitOtherThanZeroIsRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        $this->grant(hop: 1);
    }

    public function testTtlCeilingIsEnforced(): void
    {
        $this->expectException(InvalidContractException::class);
        $this->grant(ttl: 301);
    }

    public function testWildcardPermissionIsRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        $this->grant(permissions: ['*']);
    }

    public function testCanonicalGrantJsonIsStableAndSorted(): void
    {
        $json = $this->grant()->canonicalJson();
        $again = $this->grant()->canonicalJson();
        $decoded = json_decode($json, true, 8, JSON_THROW_ON_ERROR);

        self::assertSame($json, $again);
        self::assertIsArray($decoded);
        self::assertSame(array_keys($decoded), array_keys($decoded));
        $keys = array_keys($decoded);
        $sorted = $keys;
        sort($sorted);
        self::assertSame($sorted, $keys);
        self::assertNull($decoded['max_tenant']);
        self::assertSame(1, $decoded['grant_version']);
    }

    public function testRolePermissionMapDoesNotInventWildcardsOrUnmappedRoles(): void
    {
        $map = new RolePermissionMap([
            'clerk' => ['order.create', 'stock.read'],
            'manager' => ['order.create', 'order.cancel'],
        ]);
        $user = new VerifiedUserContext('42', 'https://auth.example', ['clerk', 'guest'], 'aggregator');

        self::assertSame(['order.create', 'stock.read'], $map->permissionsForRoles($user->roles));
        self::assertSame(['order.create'], $map->intersectWithUser($user, ['order.create', 'order.cancel', 'order.create']));
    }

    public function testIdenticalRoleAndPermissionStringsRemainDistinctFields(): void
    {
        $claims = $this->claims(roles: ['order.create'], scope: ['order.create']);

        self::assertSame(['order.create'], $claims->roles);
        self::assertSame(['order.create'], $claims->scope);
        self::assertSame(['order.create'], $claims->userContext()->roles);
    }

    public function testStatementMustNotOutliveSourceUser(): void
    {
        $this->expectException(InvalidContractException::class);
        $this->claims(issued: 1_000, expires: 1_060, sourceExp: 1_030);
    }

    public function testStatementMustFitGrant(): void
    {
        $grant = $this->grant();
        $ok = $this->claims();
        $otherDest = $this->claims(destination: 'payment');

        self::assertTrue($ok->fitsGrant($grant));
        self::assertFalse($otherDest->fitsGrant($grant));
        self::assertNotContains('order.create', $ok->userContext()->roles);
        self::assertSame(['clerk'], $ok->userContext()->roles);
        self::assertSame(['order.create'], $ok->scope);
    }

    public function testVerifiedDelegationKeepsRolesAndPermissionsApart(): void
    {
        $claims = $this->claims();
        $workload = new VerifiedWorkloadContext(
            new NetworkId('acme'),
            new ServiceId('aggregator'),
            new InstanceId('aggregator-01'),
            new CredentialId('cred-agg'),
        );
        $verified = new VerifiedUserDelegation(
            new DelegatedUserContext($claims->userContext(), $workload),
            $claims->grantId,
            $claims->scope,
            $claims->tenant,
            $claims->expiresAt,
            $claims->tokenId,
            $claims->sourceUserExpiresAt,
        );

        self::assertSame($workload, $verified->workload());
        self::assertSame(['clerk'], $verified->user()->roles);
        self::assertSame(['order.create'], $verified->permissions);
    }

    public function testProfileWMatchesPublishedHttpDigest(): void
    {
        $fields = $this->httpFields();
        $expected = CanonicalBinding::digest('http', $fields);

        self::assertSame($expected, DelegationBinding::profileW($fields));
        self::assertSame($expected, CanonicalBinding::digest(DelegationBindingProfile::WorkloadOnly->value, $fields));
        self::assertStringStartsWith('v2|http|', $expected);
    }

    public function testProfileDDoesNotEqualProfileWAndCommitsGrantAndStatement(): void
    {
        $fields = $this->httpFields();
        $grantJson = $this->grant()->canonicalJson();
        $statementJson = $this->claims()->canonicalJson();
        $profileW = DelegationBinding::profileW($fields);
        $profileD = DelegationBinding::profileD($fields, $grantJson, $statementJson);
        $tamperedGrant = DelegationBinding::profileD($fields, $grantJson . ' ', $statementJson);
        $tamperedStatement = DelegationBinding::profileD($fields, $grantJson, $statementJson . ' ');

        self::assertNotSame($profileW, $profileD);
        self::assertStringStartsWith('v2|http-delegation|', $profileD);
        self::assertNotSame($profileD, $tamperedGrant);
        self::assertNotSame($profileD, $tamperedStatement);
        self::assertNotSame($profileD, CanonicalBinding::digest('http', array_merge($fields, [
            hash('sha256', $grantJson),
            hash('sha256', $statementJson),
        ])));
    }

    public function testProfileWRejectsWrongFieldCount(): void
    {
        $this->expectException(InvalidContractException::class);
        DelegationBinding::profileW(['a']);
    }

    public function testVerificationContextRejectsProfileDBinding(): void
    {
        $this->expectException(InvalidContractException::class);
        new DelegationVerificationContext(
            new NetworkId('acme'),
            new ServiceId('sales'),
            'Sales',
            'createOrder',
            DelegationBinding::profileD(
                $this->httpFields(),
                $this->grant()->canonicalJson(),
                $this->claims()->canonicalJson(),
            ),
            UtcTimestamp::parse('2026-12-13T22:00:00Z'),
        );
    }

    public function testStatementRejectsProfileDBinding(): void
    {
        $this->expectException(InvalidContractException::class);
        $profileD = DelegationBinding::profileD(
            $this->httpFields(),
            $this->grant()->canonicalJson(),
            '{"placeholder":true}',
        );
        new UserDelegationClaims(
            new GrantId('agg-01-delegator-2026'),
            new NetworkId('acme'),
            new CredentialId('cred-agg'),
            new ServiceId('aggregator'),
            new InstanceId('aggregator-01'),
            '42',
            'https://auth.example',
            'aggregator',
            ['clerk'],
            new ServiceId('sales'),
            'Sales',
            'createOrder',
            ['order.create'],
            null,
            1_000,
            1_060,
            'delegationjti0001',
            $profileD,
            0,
            1_200,
        );
    }

    public function testGrantRevocationObservationsFailClosedExceptVerifiedAbsence(): void
    {
        $observed = UtcTimestamp::parse('2026-12-13T22:00:00Z');
        $fresh = UtcTimestamp::parse('2026-12-13T22:01:00Z');
        $staleUntil = UtcTimestamp::parse('2026-12-13T21:59:00Z');
        $absent = new GrantRevocationObservation(GrantRevocationObservationKind::Absent, $observed, $fresh, null);
        $unavailable = new GrantRevocationObservation(GrantRevocationObservationKind::Unavailable, $observed, null, null);
        $unverified = new GrantRevocationObservation(GrantRevocationObservationKind::Unverified, $observed, null, null);
        $stale = new GrantRevocationObservation(GrantRevocationObservationKind::Stale, $observed, $staleUntil, null);
        $revoke = new DelegatorGrantRevoke(
            'dgr-1',
            new GrantId('agg-01-delegator-2026'),
            new CredentialId('cred-agg'),
            $observed,
        );
        $effective = new GrantRevocationObservation(GrantRevocationObservationKind::Effective, $observed, $fresh, $revoke);

        self::assertFalse($absent->failsClosed());
        self::assertTrue($unavailable->failsClosed());
        self::assertTrue($unverified->failsClosed());
        self::assertTrue($stale->failsClosed());
        self::assertTrue($effective->failsClosed());
        self::assertTrue($revoke->appliesTo($this->grant()));
        $decodedRevoke = json_decode($revoke->canonicalJson(), true, 8, JSON_THROW_ON_ERROR);
        self::assertIsArray($decodedRevoke);
        $keys = array_keys($decodedRevoke);
        $sorted = $keys;
        sort($sorted);
        self::assertSame($sorted, $keys);
    }

    public function testMissingAudienceRequiresExplicitLegacyProfile(): void
    {
        $this->expectException(InvalidContractException::class);
        new UserAuthenticationPolicy(['https://auth.example'], []);
    }

    public function testLegacyMissingAudienceStillRequiresIssuers(): void
    {
        $policy = new UserAuthenticationPolicy(['https://auth.example'], [], true);
        $https = new DelegationAuthorityPolicy();

        self::assertTrue($policy->allowMissingAudience);
        self::assertTrue($https->requireHttpsForDelegation);
        self::assertSame(60, $https->defaultTtlSeconds);
        self::assertSame(300, $https->absoluteMaxTtlSeconds);
        self::assertSame(0, $https->maxHopLimit);
    }

    public function testConfigurationPolicyCannotRaiseHopLimit(): void
    {
        $this->expectException(InvalidContractException::class);
        new DelegationAuthorityPolicy(maxHopLimit: 1);
    }

    /**
     * @param list<string> $destinations
     * @param list<string> $operations
     * @param list<string> $permissions
     */
    private function grant(
        string $issuer = 'issuer-2026',
        string $member = 'member-1',
        array $destinations = ['sales'],
        array $operations = ['Sales.createOrder'],
        array $permissions = ['order.create'],
        ?TenantRestriction $tenant = null,
        int $ttl = 60,
        int $hop = 0,
    ): DelegatorGrant {
        $tenantRestriction = $tenant ?? TenantRestriction::none();

        return new DelegatorGrant(
            new GrantId('agg-01-delegator-2026'),
            1,
            new NetworkId('acme'),
            new CredentialId('cred-agg'),
            new ServiceId('aggregator'),
            new InstanceId('aggregator-01'),
            new KeyId($member),
            new KeyId($issuer),
            ['https://auth.example'],
            $permissions,
            $destinations,
            $operations,
            $tenantRestriction,
            $ttl,
            $hop,
            UtcTimestamp::parse('2026-12-13T00:00:00Z'),
            UtcTimestamp::parse('2026-12-14T00:00:00Z'),
        );
    }

    /**
     * @param list<string> $roles
     * @param list<string> $scope
     */
    private function claims(
        array $roles = ['clerk'],
        array $scope = ['order.create'],
        string $destination = 'sales',
        int $issued = 1_000,
        int $expires = 1_060,
        int $sourceExp = 1_200,
    ): UserDelegationClaims {
        $binding = DelegationBinding::profileW($this->httpFields());

        return new UserDelegationClaims(
            new GrantId('agg-01-delegator-2026'),
            new NetworkId('acme'),
            new CredentialId('cred-agg'),
            new ServiceId('aggregator'),
            new InstanceId('aggregator-01'),
            '42',
            'https://auth.example',
            'aggregator',
            $roles,
            new ServiceId($destination),
            'Sales',
            'createOrder',
            $scope,
            null,
            $issued,
            $expires,
            'delegationjti0001',
            $binding,
            0,
            $sourceExp,
        );
    }

    /**
     * @return list<string>
     */
    private function httpFields(): array
    {
        return [
            'POST',
            'sales',
            '/api/Sales/createOrder',
            '0',
            str_repeat('a', 64),
            'application/json',
            '',
            '',
        ];
    }
}
