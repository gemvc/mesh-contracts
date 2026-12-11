<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Support;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Lexical checks for a wire-schema-version-1 JSON Schema object.
 * This is not a full JSON Schema validator.
 */
final class JsonSchema
{
    public const TYPES = ['null', 'boolean', 'object', 'array', 'number', 'integer', 'string'];

    public static function assertObject(string $json, string $label, int $maxBytes): void
    {
        if ($json === '' || strlen($json) > $maxBytes) {
            throw new InvalidContractException($label . ' schema must be 1 byte to ' . $maxBytes . ' bytes of JSON.');
        }
        if (str_contains($json, '<?php') || str_contains($json, '<?=')) {
            throw new InvalidContractException($label . ' schema must be data, not PHP source.');
        }
        $decoded = json_decode($json, true, 64);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded) || array_is_list($decoded)) {
            throw new InvalidContractException($label . ' schema must be a JSON object.');
        }
        if (isset($decoded['$ref'])) {
            if (!is_string($decoded['$ref']) || $decoded['$ref'] === '') {
                throw new InvalidContractException($label . ' schema $ref must be a non-empty string.');
            }

            return;
        }
        if (!isset($decoded['type']) || !is_string($decoded['type']) || !in_array($decoded['type'], self::TYPES, true)) {
            throw new InvalidContractException(
                $label . ' schema type must be one of: ' . implode(', ', self::TYPES) . '.'
            );
        }
    }
}
