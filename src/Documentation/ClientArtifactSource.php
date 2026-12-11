<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

use Gemvc\Mesh\Contracts\Identity\ServiceId;

/**
 * Names a generated client. Implementations write files in their own package.
 * This method returns metadata only.
 */
interface ClientArtifactSource
{
    public function describe(ServiceId $serviceId, ClientLanguage $language): ArtifactMetadata;
}
