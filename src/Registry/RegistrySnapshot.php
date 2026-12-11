<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Registry;

use Gemvc\Mesh\Contracts\Identity\Revision;
use Gemvc\Mesh\Contracts\Security\SignedDocument;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * A point-in-time bundle of still-signed documents. The snapshot type does not imply verification.
 *
 * @param list<SignedDocument> $definitions
 * @param list<SignedDocument> $instances
 * @param list<SignedDocument> $revocations
 */
final readonly class RegistrySnapshot
{
    /**
     * @param list<SignedDocument> $definitions
     * @param list<SignedDocument> $instances
     * @param list<SignedDocument> $revocations
     */
    public function __construct(
        public Revision $revision,
        public UtcTimestamp $capturedAt,
        public array $definitions,
        public array $instances,
        public array $revocations,
    ) {
    }
}
