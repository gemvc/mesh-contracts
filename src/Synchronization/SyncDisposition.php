<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Synchronization;

/**
 * Local classification of one change. This is not a consensus vote.
 * Duplicate means the same revision and the same signed bytes were already applied.
 * Stale means the incoming revision is older.
 * Conflict means the same revision arrived with different bytes and both signatures verify.
 */
enum SyncDisposition: string
{
    case Applied = 'applied';
    case Duplicate = 'duplicate';
    case Stale = 'stale';
    case Conflict = 'conflict';
}
