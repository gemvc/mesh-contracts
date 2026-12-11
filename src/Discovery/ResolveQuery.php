<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Discovery;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Manifest\TransportKind;
use Gemvc\Mesh\Contracts\Node\NodeCapability;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/** What a caller needs. Resolution uses a local verified cache unless the implementation documents otherwise. */
final readonly class ResolveQuery
{
    public function __construct(
        public ServiceId $serviceId,
        public string $contractVersion,
        public TransportKind $transport,
        public NodeCapability $requiredCapability,
        public UtcTimestamp $now,
    ) {
        if ($contractVersion === '' || strlen($contractVersion) > 64) {
            throw new InvalidContractException('Resolve query needs a contract version.');
        }
    }
}
