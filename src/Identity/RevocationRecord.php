<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/** A signed revocation is distributed as a {@see \Gemvc\Mesh\Contracts\Security\SignedDocument}. This is the payload. */
final readonly class RevocationRecord
{
    public function __construct(
        public string $serial,
        public SubjectKind $subjectKind,
        public string $subjectId,
        public UtcTimestamp $effectiveAt,
    ) {
        \Gemvc\Mesh\Contracts\Support\Identifier::assert($serial, 'Revocation serial');
        \Gemvc\Mesh\Contracts\Support\Identifier::assert($subjectId, 'Revocation subject');
    }
}
