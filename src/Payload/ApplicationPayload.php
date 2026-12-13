<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Payload;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Support\UnparsedReference;

/**
 * Application bytes plus the metadata that changes how those bytes are read.
 *
 * The digest is derived from the bytes on each call. This type does not parse
 * the bytes and does not limit their length. Transport contracts apply size limits.
 */
final readonly class ApplicationPayload
{
    public const DEFAULT_MEDIA_TYPE = 'application/octet-stream';

    /** @var array<string, string> */
    public array $parameters;

    public string $mediaType;

    public ?string $contentEncoding;

    public ?string $schemaRef;

    /**
     * @param array<string, string> $parameters names are case-insensitive; values keep their case
     */
    public function __construct(
        public string $bytes,
        string $mediaType = self::DEFAULT_MEDIA_TYPE,
        array $parameters = [],
        ?string $contentEncoding = null,
        ?string $schemaRef = null,
    ) {
        $this->mediaType = self::canonicalType($mediaType);
        $this->parameters = self::canonicalParameters($parameters);
        $this->contentEncoding = self::canonicalEncoding($contentEncoding);
        $this->schemaRef = UnparsedReference::optional($schemaRef, 'Schema reference');
    }

    public function size(): int
    {
        return strlen($this->bytes);
    }

    public function sha256(): string
    {
        return hash('sha256', $this->bytes);
    }

    /**
     * One Content-Type value: lowercase type/subtype, then parameters sorted by name.
     * Token values stay bare. Every other value is a quoted string.
     */
    public function contentType(): string
    {
        $header = $this->mediaType;
        foreach ($this->parameters as $name => $value) {
            $header .= '; ' . $name . '=' . self::emitValue($value);
        }

        return $header;
    }

    private static function canonicalType(string $mediaType): string
    {
        self::rejectControls($mediaType, 'Media type');
        if (preg_match('@^[!#$%&\'*+.^_`|~0-9A-Za-z-]+/[!#$%&\'*+.^_`|~0-9A-Za-z-]+$@', $mediaType) !== 1) {
            throw new InvalidContractException('Media type must be a type and subtype without parameters.');
        }

        return strtolower($mediaType);
    }

    /**
     * @param array<mixed> $parameters
     * @return array<string, string>
     */
    private static function canonicalParameters(array $parameters): array
    {
        if (array_is_list($parameters) && $parameters !== []) {
            throw new InvalidContractException('Media type parameters must be a name to value map.');
        }
        if (count($parameters) > 16) {
            throw new InvalidContractException('Media type parameter count is not supported.');
        }
        $canonical = [];
        foreach ($parameters as $name => $value) {
            if (!is_string($name) || !is_string($value)) {
                throw new InvalidContractException('Media type parameters must be strings.');
            }
            self::rejectControls($name, 'Media type parameter name');
            self::rejectControls($value, 'Media type parameter value');
            if (preg_match('/^[!#$%&\'*+.^_`|~0-9A-Za-z-]{1,64}$/', $name) !== 1) {
                throw new InvalidContractException('Media type parameter name is not a token.');
            }
            if (strlen($value) > 256) {
                throw new InvalidContractException('Media type parameter value is too long.');
            }
            $canonicalName = strtolower($name);
            if (isset($canonical[$canonicalName])) {
                throw new InvalidContractException('Media type parameter ' . $canonicalName . ' is duplicated.');
            }
            $canonical[$canonicalName] = $value;
        }
        ksort($canonical, SORT_STRING);

        return $canonical;
    }

    private static function canonicalEncoding(?string $contentEncoding): ?string
    {
        if ($contentEncoding === null) {
            return null;
        }
        self::rejectControls($contentEncoding, 'Content encoding');
        if (preg_match('/^[!#$%&\'*+.^_`|~0-9A-Za-z-]{1,32}$/', $contentEncoding) !== 1) {
            throw new InvalidContractException('Content encoding must be one token.');
        }

        return strtolower($contentEncoding);
    }

    private static function emitValue(string $value): string
    {
        if (preg_match('/^[!#$%&\'*+.^_`|~0-9A-Za-z-]+$/', $value) === 1) {
            return $value;
        }

        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
    }

    private static function rejectControls(string $value, string $label): void
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            throw new InvalidContractException($label . ' must not contain control characters.');
        }
    }
}
