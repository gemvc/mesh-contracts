<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\ReplayRejectedException;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Accepts a nonce once inside the implementation's window.
 *
 * Consumers: enrollment and workload authentication.
 * Implementations: a local store. This package does not store nonces.
 * GEMVC user JWTs carry `token_id` and do not currently reject reuse; this guard is the mesh responsibility.
 *
 * @throws ReplayRejectedException
 */
interface ReplayGuard
{
    public function accept(string $nonce, UtcTimestamp $seenAt): void;
}
