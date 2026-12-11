<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Routing;

use Gemvc\Mesh\Contracts\Exception\AuthorizationDenied;
use Gemvc\Mesh\Contracts\Exception\RouteNotRegisteredException;
use Gemvc\Mesh\Contracts\Security\DelegatedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedWorkloadContext;

/**
 * Resolves an external logical route to a published endpoint on a selected instance.
 *
 * Consumers: the aggregator capability.
 * Implementations: a module that reads verified definitions. An unrestricted proxy is not an implementation of this interface.
 * A null subject is valid only when the endpoint policy is public. Anything else throws.
 *
 * @throws RouteNotRegisteredException when the endpoint is not on the definition
 * @throws AuthorizationDenied when the verified subject does not satisfy the policy
 */
interface RouteResolver
{
    public function resolve(
        LogicalRoute $route,
        VerifiedUserContext|VerifiedWorkloadContext|DelegatedUserContext|null $subject,
    ): RoutingDecision;
}
