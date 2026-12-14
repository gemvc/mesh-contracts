<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\ServiceId;

/**
 * Optional discovery record for one service's OpenAPI JSON resource.
 *
 * The path is a leading slash, then 1 to 200 characters from `[A-Za-z0-9_./-]`.
 * Every segment after the slash is non-empty and is not `.` or `..`, so a trailing
 * slash is rejected. It is a path on an already verified instance, not an absolute URL.
 * Validating this object does not authorize a network request.
 *
 * `apiVersion` is the API's own version. `revision` is this descriptor's revision.
 * Neither is a Composer package version. `openapiVersion` is `3.x.y` and at most 64 bytes.
 * The descriptor carries no organization, instance, key, credential, or document body.
 */
final readonly class DocumentationDescriptor
{
    public const SCHEMA_VERSION = 1;

    public function __construct(
        public ServiceId $serviceId,
        public string $path,
        public string $apiVersion,
        public string $openapiVersion,
        public DocumentationVisibility $visibility = DocumentationVisibility::Workload,
        public ?string $fingerprint = null,
        public ?int $revision = null,
    ) {
        self::assertPath($path);
        self::assertApiVersion($apiVersion);
        self::assertOpenApiVersion($openapiVersion);
        if ($fingerprint !== null && preg_match('/\A[a-f0-9]{64}\z/', $fingerprint) !== 1) {
            throw new InvalidContractException('Documentation fingerprint must be a lowercase SHA-256 hex digest.');
        }
        if ($revision !== null && $revision < 1) {
            throw new InvalidContractException('Documentation descriptor revision starts at 1.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $allowed = [
            'descriptor_version' => true,
            'service_id' => true,
            'path' => true,
            'api_version' => true,
            'openapi_version' => true,
            'visibility' => true,
            'fingerprint' => true,
            'revision' => true,
        ];
        foreach ($data as $key => $value) {
            if (!isset($allowed[$key])) {
                throw new InvalidContractException('Documentation descriptor contains an unknown field.');
            }
        }
        if (($data['descriptor_version'] ?? null) !== self::SCHEMA_VERSION) {
            throw new InvalidContractException('Only documentation descriptor version 1 is defined.');
        }
        $serviceId = $data['service_id'] ?? null;
        $path = $data['path'] ?? null;
        $apiVersion = $data['api_version'] ?? null;
        $openapiVersion = $data['openapi_version'] ?? null;
        if (!is_string($serviceId) || !is_string($path) || !is_string($apiVersion) || !is_string($openapiVersion)) {
            throw new InvalidContractException('Documentation descriptor identity, path, and version fields must be strings.');
        }

        $visibility = DocumentationVisibility::Workload;
        if (array_key_exists('visibility', $data)) {
            $declared = $data['visibility'];
            if ($declared === DocumentationVisibility::Workload->value) {
                $visibility = DocumentationVisibility::Workload;
            } elseif ($declared === DocumentationVisibility::Public->value) {
                $visibility = DocumentationVisibility::Public;
            } else {
                throw new InvalidContractException('Documentation visibility must be workload or public.');
            }
        }

        $fingerprint = null;
        if (array_key_exists('fingerprint', $data)) {
            if (!is_string($data['fingerprint'])) {
                throw new InvalidContractException('Documentation fingerprint must be a string.');
            }
            $fingerprint = $data['fingerprint'];
        }

        $revision = null;
        if (array_key_exists('revision', $data)) {
            if (!is_int($data['revision'])) {
                throw new InvalidContractException('Documentation descriptor revision must be an integer.');
            }
            $revision = $data['revision'];
        }

        return new self(
            new ServiceId($serviceId),
            $path,
            $apiVersion,
            $openapiVersion,
            $visibility,
            $fingerprint,
            $revision,
        );
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        $data = [
            'descriptor_version' => self::SCHEMA_VERSION,
            'service_id' => $this->serviceId->value,
            'path' => $this->path,
            'api_version' => $this->apiVersion,
            'openapi_version' => $this->openapiVersion,
            'visibility' => $this->visibility->value,
        ];
        if ($this->fingerprint !== null) {
            $data['fingerprint'] = $this->fingerprint;
        }
        if ($this->revision !== null) {
            $data['revision'] = $this->revision;
        }

        return $data;
    }

    private static function assertPath(string $path): void
    {
        if (rawurldecode($path) !== $path || preg_match('#\A/[A-Za-z0-9_./-]{1,200}\z#', $path) !== 1 || str_contains($path, '//')) {
            throw new InvalidContractException('Documentation path must be a relative path on the service instance.');
        }
        $segments = explode('/', $path);
        foreach (array_slice($segments, 1) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new InvalidContractException('Documentation path must be a relative path on the service instance.');
            }
        }
    }

    private static function assertApiVersion(string $apiVersion): void
    {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9._+-]{0,63}\z/', $apiVersion) !== 1) {
            throw new InvalidContractException('API version must be a version token, not a package version or a credential.');
        }
    }

    private static function assertOpenApiVersion(string $openapiVersion): void
    {
        if (strlen($openapiVersion) > 64 || preg_match('/\A3\.[0-9]+\.[0-9]+\z/', $openapiVersion) !== 1) {
            throw new InvalidContractException('OpenAPI version must be 3.x.y within 64 bytes.');
        }
    }
}
