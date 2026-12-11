<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Describes a generated client artifact. The bytes of the artifact are not part of this type
 * so a registry cannot hand a node something to eval.
 */
final readonly class ArtifactMetadata
{
    public function __construct(
        public ServiceId $serviceId,
        public ClientLanguage $language,
        public string $contractVersion,
        public string $sha256,
        public UtcTimestamp $generatedAt,
    ) {
        if ($contractVersion === '' || strlen($contractVersion) > 64) {
            throw new InvalidContractException('Artifact contract version is invalid.');
        }
        if (preg_match('/^[a-f0-9]{64}$/', $sha256) !== 1) {
            throw new InvalidContractException('Artifact digest must be SHA-256 lowercase hex.');
        }
    }
}
