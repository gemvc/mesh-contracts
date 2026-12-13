<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Transport;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Unverified HTTP header entries, in order.
 *
 * Names are compared case-insensitively and are not rewritten.
 * Repeated names stay repeated entries. This type never joins values with a comma.
 * Forwarders copy the entries in order. They do not combine values, and they do not
 * treat any entry as a verified identity. Identity is established only by the authenticators.
 *
 * Hop-by-hop headers are rejected so they cannot be forwarded by accident.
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

    /** @var list<array{0: string, 1: string}> */
    public array $entries;

    /** @param array<mixed> $entries */
    public function __construct(array $entries)
    {
        if (!array_is_list($entries)) {
            throw new InvalidContractException('Header entries must be a list of name/value pairs.');
        }
        $checked = [];
        foreach ($entries as $entry) {
            if (!is_array($entry) || !array_is_list($entry) || count($entry) !== 2) {
                throw new InvalidContractException('Each header entry is a name and one value.');
            }
            $name = $entry[0];
            $value = $entry[1];
            if (!is_string($name) || !is_string($value)) {
                throw new InvalidContractException('Each header entry is a name and one value.');
            }
            if (preg_match('/^[A-Za-z0-9-]{1,64}$/', $name) !== 1) {
                throw new InvalidContractException('Header name is invalid.');
            }
            if (in_array(strtolower($name), self::HOP_BY_HOP, true)) {
                throw new InvalidContractException('Hop-by-hop header ' . $name . ' is not forwardable.');
            }
            if (preg_match("/[\\r\\n]/", $value) === 1) {
                throw new InvalidContractException('Header value must not contain CR or LF.');
            }
            $checked[] = [$name, $value];
        }
        $this->entries = $checked;
    }

    /**
     * Every value for this name, in entry order. The list is not joined.
     *
     * @return list<string>
     */
    public function values(string $name): array
    {
        $needle = strtolower($name);
        $values = [];
        foreach ($this->entries as $entry) {
            if (strtolower($entry[0]) === $needle) {
                $values[] = $entry[1];
            }
        }

        return $values;
    }

    /**
     * Content-Type, Content-Encoding, and Content-Length belong on {@see \Gemvc\Mesh\Contracts\Payload\ApplicationPayload}.
     */
    public function rejectPayloadMetadata(): void
    {
        foreach (['content-type', 'content-encoding', 'content-length'] as $name) {
            if ($this->values($name) !== []) {
                throw new InvalidContractException('Header ' . $name . ' duplicates application payload metadata.');
            }
        }
    }
}
