<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

/**
 * Compact RS256 JWS scheme for a user-delegation statement.
 * This package does not encode or verify JWS.
 */
final class UserDelegationStatement
{
    public const SCHEME = UserDelegationClaims::SCHEME;

    public const DEFAULT_TTL_SECONDS = UserDelegationClaims::DEFAULT_TTL_SECONDS;
}
