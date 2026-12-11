<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Synchronization;

enum ChangeKind: string
{
    case UpsertDefinition = 'upsert_definition';
    case UpsertInstance = 'upsert_instance';
    case RemoveInstance = 'remove_instance';
    case Revoke = 'revoke';
}
