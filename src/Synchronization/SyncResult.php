<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Synchronization;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\Revision;

final readonly class SyncResult
{
    public function __construct(
        public SyncDisposition $disposition,
        public Revision $localRevision,
        public ?Revision $conflictingRevision,
    ) {
        if ($disposition === SyncDisposition::Conflict && $conflictingRevision === null) {
            throw new InvalidContractException('A conflict result names both revisions.');
        }
        if ($disposition !== SyncDisposition::Conflict && $conflictingRevision !== null) {
            throw new InvalidContractException('Only a conflict result carries a second revision.');
        }
    }
}
