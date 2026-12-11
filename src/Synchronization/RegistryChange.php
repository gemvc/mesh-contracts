<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Synchronization;

use Gemvc\Mesh\Contracts\Identity\Revision;
use Gemvc\Mesh\Contracts\Security\SignedDocument;

final readonly class RegistryChange
{
    public function __construct(
        public ChangeKind $kind,
        public Revision $revision,
        public SignedDocument $document,
        public ?Revision $previousRevision,
    ) {
    }
}
