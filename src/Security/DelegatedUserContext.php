<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

/**
 * A verified user presented by a verified workload (the aggregator or a peer).
 * Both halves are already verified types. Raw headers cannot populate this object.
 */
final readonly class DelegatedUserContext
{
    public function __construct(
        public VerifiedUserContext $user,
        public VerifiedWorkloadContext $presenter,
    ) {
    }
}
