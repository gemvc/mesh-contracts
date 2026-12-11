<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

enum SubjectKind: string
{
    case Service = 'service';
    case Instance = 'instance';
    case Credential = 'credential';
}
