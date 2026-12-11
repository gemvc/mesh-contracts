<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Tests\Unit;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Manifest\MeshEndpoint;
use Gemvc\Mesh\Contracts\Node\CapabilitySet;
use Gemvc\Mesh\Contracts\Node\NodeCapability;
use Gemvc\Mesh\Contracts\Security\AuthRequirement;
use Gemvc\Mesh\Contracts\Security\AuthorizationPolicy;
use PHPUnit\Framework\TestCase;

final class CapabilityAndPolicyTest extends TestCase
{
    public function testEnabledConfigurationWithoutAuthorizationGrantsNothing(): void
    {
        $set = CapabilitySet::effective(
            [NodeCapability::Aggregator, NodeCapability::Business],
            [NodeCapability::Aggregator, NodeCapability::Business],
            [],
        );

        self::assertFalse($set->allows(NodeCapability::Aggregator));
        self::assertFalse($set->allows(NodeCapability::Business));
        self::assertSame([], $set->capabilities);
    }

    public function testEffectiveSetIsTheIntersection(): void
    {
        $set = CapabilitySet::effective(
            [NodeCapability::Business, NodeCapability::Aggregator, NodeCapability::Registry],
            [NodeCapability::Business, NodeCapability::Aggregator],
            [NodeCapability::Aggregator],
        );

        self::assertTrue($set->allows(NodeCapability::Aggregator));
        self::assertFalse($set->allows(NodeCapability::Business));
        self::assertFalse($set->allows(NodeCapability::Registry));
    }

    public function testPublicPolicyMayOmitPermissions(): void
    {
        $policy = new AuthorizationPolicy(AuthRequirement::Public, []);

        self::assertSame(AuthRequirement::Public, $policy->requirement);
    }

    public function testUserPolicyWithoutPermissionsFailsClosed(): void
    {
        $this->expectException(InvalidContractException::class);
        new AuthorizationPolicy(AuthRequirement::User, []);
    }

    public function testWildcardPermissionIsRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        new AuthorizationPolicy(AuthRequirement::Workload, ['*']);
    }

    public function testMeshAttributeRequiresPermissionsForUsers(): void
    {
        $this->expectException(InvalidContractException::class);
        new MeshEndpoint('POST', 'user', []);
    }

    public function testMeshAttributeAcceptsAnExplicitPermission(): void
    {
        $endpoint = new MeshEndpoint('POST', 'user', ['invoice.pay']);

        self::assertSame(AuthRequirement::User, $endpoint->policy->requirement);
        self::assertSame(['invoice.pay'], $endpoint->policy->permissions);
    }
}
