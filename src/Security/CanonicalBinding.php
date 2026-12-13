<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Transport-neutral digest for binding version 2.
 *
 * The caller supplies the domain and the ordered fields. This class does not
 * interpret HTTP paths, broker keys, or payload bytes. The preimage records
 * the version, the domain, the field count, and the byte length of every field.
 * The result is `v2|{domain}|{sha256 hex}`. A version 1 string does not match.
 */
final class CanonicalBinding
{
    /**
     * @param array<mixed> $fields
     */
    public static function digest(string $domain, array $fields): string
    {
        if (preg_match('/^[a-z][a-z0-9-]{0,15}$/', $domain) !== 1) {
            throw new InvalidContractException('Binding domain is not canonical.');
        }
        if (!array_is_list($fields)) {
            throw new InvalidContractException('Binding fields must be an ordered list.');
        }
        if (count($fields) > 64) {
            throw new InvalidContractException('Binding field count is not supported.');
        }
        $preimage = "gemvc-binding\n2\n" . strlen($domain) . ':' . $domain . "\n" . count($fields) . "\n";
        foreach ($fields as $field) {
            if (!is_string($field)) {
                throw new InvalidContractException('Binding field must be a string.');
            }
            if (strlen($field) > 65536) {
                throw new InvalidContractException('Binding field is too long.');
            }
            $preimage .= strlen($field) . ':' . $field . "\n";
        }

        return 'v2|' . $domain . '|' . hash('sha256', $preimage);
    }

    public static function assertVersion2(string $binding): void
    {
        if (preg_match('/^v2\|[a-z][a-z0-9-]{0,15}\|[a-f0-9]{64}$/', $binding) !== 1) {
            throw new InvalidContractException('Binding is not version 2.');
        }
    }
}
