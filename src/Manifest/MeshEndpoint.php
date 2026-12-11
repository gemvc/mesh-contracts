<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Manifest;

use Attribute;
use Gemvc\Mesh\Contracts\Security\AuthRequirement;
use Gemvc\Mesh\Contracts\Security\AuthorizationPolicy;

/**
 * Opt-in publication marker for a PHP method. Reflection that sees this attribute
 * may emit an {@see EndpointDescriptor}. Methods without it stay off the mesh.
 * The constructor builds an {@see AuthorizationPolicy}, so a missing permission list fails closed.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class MeshEndpoint
{
    public AuthorizationPolicy $policy;
    public HttpMethod $verb;

    /** @param list<string> $permissions */
    public function __construct(
        string $httpMethod = 'POST',
        string $auth = 'user',
        array $permissions = [],
        public bool $idempotent = false,
    ) {
        $verb = HttpMethod::tryFrom(strtoupper($httpMethod));
        if ($verb === null) {
            throw new \Gemvc\Mesh\Contracts\Exception\InvalidContractException('MeshEndpoint httpMethod is not a supported verb.');
        }
        $requirement = AuthRequirement::tryFrom($auth);
        if ($requirement === null) {
            throw new \Gemvc\Mesh\Contracts\Exception\InvalidContractException('MeshEndpoint auth is not a supported requirement.');
        }
        $this->verb = $verb;
        $this->policy = new AuthorizationPolicy($requirement, $permissions);
    }
}
