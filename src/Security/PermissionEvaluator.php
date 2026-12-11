<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

/**
 * Compares a verified subject with a policy. Missing policy is not representable:
 * {@see AuthorizationPolicy} refuses to construct a non-public empty list.
 *
 * Consumers: aggregator and business services.
 * Implementations: one evaluator. Resource ownership stays in the business service, outside this method.
 *
 * Deny is a return value. Implementations may also throw {@see \Gemvc\Mesh\Contracts\Exception\AuthorizationDenied}
 * when the call must abort. They must not return Allow for a public policy that was never supplied.
 */
interface PermissionEvaluator
{
    public function evaluate(
        VerifiedUserContext|VerifiedWorkloadContext|DelegatedUserContext $subject,
        AuthorizationPolicy $policy,
    ): AuthorizationDecision;
}
