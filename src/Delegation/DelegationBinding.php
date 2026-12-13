<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Security\CanonicalBinding;

/**
 * CanonicalBinding version 2 profiles for user delegation.
 *
 * Profile W is domain `http` and the ordered field list from mesh-http 0.2.0
 * `HttpRequestBinding::digest`: method, destination service id, path, query-pair count,
 * each query name and value (sorted names), payload SHA-256, contentType, content encoding
 * or empty, schema ref or empty. Empty query ⇒ eight fields; each query pair adds two fields.
 * This class does not reinterpret those strings.
 *
 * Profile D is domain `http-delegation` plus SHA-256 of grant canonical JSON and SHA-256 of
 * statement canonical JSON. There is no fallback to Profile W.
 *
 * The statement `bnd` field is Profile W (the base request). Putting Profile D in the statement
 * would be circular: Profile D hashes the statement JSON. The workload proof `bnd` is Profile D.
 */
final class DelegationBinding
{
    public const HTTP_FIXED_FIELD_COUNT = 8;

    /**
     * @param list<string> $httpFields
     */
    public static function profileW(array $httpFields): string
    {
        self::assertHttpFields($httpFields);
        $binding = CanonicalBinding::digest(DelegationBindingProfile::WorkloadOnly->value, $httpFields);
        CanonicalBinding::assertVersion2($binding);

        return $binding;
    }

    /**
     * @param list<string> $httpFields
     */
    public static function profileD(array $httpFields, string $grantCanonicalJson, string $statementCanonicalJson): string
    {
        self::assertHttpFields($httpFields);
        if ($grantCanonicalJson === '' || $statementCanonicalJson === '') {
            throw new InvalidContractException('Profile D requires grant and statement canonical JSON.');
        }
        $fields = $httpFields;
        $fields[] = hash('sha256', $grantCanonicalJson);
        $fields[] = hash('sha256', $statementCanonicalJson);
        $binding = CanonicalBinding::digest(DelegationBindingProfile::Delegated->value, $fields);
        CanonicalBinding::assertVersion2($binding);

        return $binding;
    }

    /**
     * @param list<string> $httpFields
     */
    private static function assertHttpFields(array $httpFields): void
    {
        $count = count($httpFields);
        if ($count < self::HTTP_FIXED_FIELD_COUNT || ($count - self::HTTP_FIXED_FIELD_COUNT) % 2 !== 0) {
            throw new InvalidContractException('HTTP binding profile requires the mesh-http 0.2.0 field list (8 + 2×query pairs).');
        }
    }
}
