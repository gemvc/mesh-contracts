<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Transport;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Unverified HTTP headers. Hop-by-hop headers are rejected so they cannot be forwarded by accident.
 * Identity is carried by verified context types, not by a header in this map.
 *
 * @param array<string, string> $values
 */
final readonly class HeaderMap
{
    private const HOP_BY_HOP = [
        'connection',
        'keep-alive',
        'transfer-encoding',
        'te',
        'trailer',
        'upgrade',
        'proxy-authorization',
        'proxy-authenticate',
    ];

    /** @param array<string, string> $values */
    public function __construct(public array $values)
    {
        foreach ($values as $name => $value) {
            if (preg_match('/^[A-Za-z0-9-]{1,64}$/', (string) $name) !== 1) {
                throw new InvalidContractException('Header name is invalid.');
            }
            if (in_array(strtolower($name), self::HOP_BY_HOP, true)) {
                throw new InvalidContractException('Hop-by-hop header ' . $name . ' is not forwardable.');
            }
            if (preg_match("/[\\r\\n]/", $value) === 1) {
                throw new InvalidContractException('Header value must not contain CR or LF.');
            }
        }
    }
}
