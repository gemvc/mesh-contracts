<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\AuthenticationFailed;

/**
 * Turns unverified user material into a verified user context.
 *
 * Consumers: aggregator capability and business services.
 * Implementations: an adapter over GEMVC JWT verification, or another issuer.
 * GEMVC today checks `user_id`, `exp`, and optional `iss`. Audience is optional here until that check exists.
 *
 * @throws AuthenticationFailed
 */
interface UserAuthenticator
{
    public function authenticate(UnverifiedMaterial $presented): VerifiedUserContext;
}
