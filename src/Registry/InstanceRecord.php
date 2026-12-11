<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Registry;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Identity\Revision;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/** Dynamic registration. Addresses come from here. API shape comes from the service definition. */
final readonly class InstanceRecord
{
    public function __construct(
        public ServiceId $serviceId,
        public InstanceId $instanceId,
        public Revision $definitionRevision,
        public string $baseUrl,
        public UtcTimestamp $notAfter,
    ) {
        $parts = parse_url($baseUrl);
        if (!is_array($parts)) {
            throw new InvalidContractException('Instance base URL is not a URL.');
        }
        $scheme = $parts['scheme'] ?? '';
        if ($scheme !== 'https' && $scheme !== 'http') {
            throw new InvalidContractException('Instance base URL must be http or https.');
        }
        if (!isset($parts['host']) || $parts['host'] === '') {
            throw new InvalidContractException('Instance base URL needs a host.');
        }
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new InvalidContractException('Instance base URL must not carry userinfo, a query, or a fragment.');
        }
        if ($definitionRevision->value < 1) {
            throw new InvalidContractException('Instance record must name a service definition revision.');
        }
    }

    public function isExpired(UtcTimestamp $now): bool
    {
        return !$now->isBefore($this->notAfter);
    }
}
