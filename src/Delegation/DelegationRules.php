<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Shared lexical rules for delegation documents. This class does not sign or verify.
 */
final class DelegationRules
{
    public const PERMISSION_PATTERN = '/^[a-z0-9][a-z0-9._-]{0,63}$/';

    public const USER_ISSUER_MAX_LENGTH = 256;

    public static function permission(string $permission, string $label = 'Permission'): string
    {
        if (preg_match(self::PERMISSION_PATTERN, $permission) !== 1) {
            throw new InvalidContractException($label . ' must be an explicit identifier, not a wildcard.');
        }

        return $permission;
    }

    public static function userIssuer(string $issuer): string
    {
        if ($issuer === '' || strlen($issuer) > self::USER_ISSUER_MAX_LENGTH) {
            throw new InvalidContractException('User issuer must be 1 to 256 characters.');
        }

        return $issuer;
    }

    public static function role(string $role): string
    {
        if ($role === '' || $role === '*') {
            throw new InvalidContractException('User roles must be explicit.');
        }

        return $role;
    }

    public static function operation(string $operation): string
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9]{0,63}\.[A-Za-z][A-Za-z0-9]{0,63}$/', $operation) !== 1) {
            throw new InvalidContractException('Operation must be ApiService.apiMethod.');
        }

        return $operation;
    }

    /**
     * @param list<string> $items
     * @param callable(string): string $normalize
     * @return list<string>
     */
    public static function uniqueNonEmpty(array $items, callable $normalize, string $label): array
    {
        $out = [];
        foreach ($items as $item) {
            $normalized = $normalize($item);
            if (in_array($normalized, $out, true)) {
                throw new InvalidContractException($label . ' must not contain duplicates.');
            }
            $out[] = $normalized;
        }

        return $out;
    }

    /**
     * @param list<string> $subset
     * @param list<string> $allowed
     */
    public static function isSubset(array $subset, array $allowed): bool
    {
        foreach ($subset as $item) {
            if (!in_array($item, $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    public static function formatTimestamp(UtcTimestamp $timestamp): string
    {
        return $timestamp->instant->format('Y-m-d\TH:i:s\Z');
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function canonicalJson(array $fields): string
    {
        ksort($fields);

        return json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
