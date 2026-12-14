<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Tests\Unit;

use Gemvc\Mesh\Contracts\Documentation\DocumentationDescriptor;
use Gemvc\Mesh\Contracts\Documentation\DocumentationDescriptorSet;
use Gemvc\Mesh\Contracts\Documentation\DocumentationVisibility;
use Gemvc\Mesh\Contracts\Documentation\FederatedDocument;
use Gemvc\Mesh\Contracts\Documentation\SchemaDocument;
use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\KeyId;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\Revision;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Manifest\ServiceDefinition;
use Gemvc\Mesh\Contracts\Manifest\TransportKind;
use Gemvc\Mesh\Contracts\Security\AuthRequirement;
use Gemvc\Mesh\Contracts\Support\PublicMaterial;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DocumentationDescriptorTest extends TestCase
{
    public function testDefaultVisibilityIsWorkloadAndPublicIsExplicit(): void
    {
        $descriptor = new DocumentationDescriptor(
            new ServiceId('ledger'),
            '/docs/openapi.json',
            '2026.1',
            '3.1.0',
        );

        self::assertSame(DocumentationVisibility::Workload, $descriptor->visibility);
        self::assertSame('2026.1', $descriptor->apiVersion);
        self::assertSame('3.1.0', $descriptor->openapiVersion);
        self::assertNull($descriptor->revision);
        self::assertNull($descriptor->fingerprint);
        self::assertArrayNotHasKey('package_version', $descriptor->toArray());
        self::assertSame('workload', $descriptor->toArray()['visibility']);

        $public = DocumentationDescriptor::fromArray([
            'descriptor_version' => 1,
            'service_id' => 'ledger',
            'path' => '/docs/openapi.json',
            'api_version' => '2026.1',
            'openapi_version' => '3.0.3',
            'visibility' => 'public',
            'fingerprint' => str_repeat('ab', 32),
            'revision' => 4,
        ]);

        self::assertSame(DocumentationVisibility::Public, $public->visibility);
        self::assertSame(4, $public->revision);
        self::assertSame($public->toArray(), DocumentationDescriptor::fromArray($public->toArray())->toArray());
    }

    public function testOmittedVisibilityStaysWorkload(): void
    {
        $descriptor = DocumentationDescriptor::fromArray([
            'descriptor_version' => 1,
            'service_id' => 'ledger',
            'path' => '/docs/openapi.json',
            'api_version' => '1.0.0',
            'openapi_version' => '3.1.0',
        ]);

        self::assertSame(DocumentationVisibility::Workload, $descriptor->visibility);
        self::assertNotSame(AuthRequirement::Workload, $descriptor->visibility);
    }

    public function testDescriptorIsOptionalForAnExistingServiceDefinition(): void
    {
        $definition = new ServiceDefinition(
            2,
            new NetworkId('acme'),
            new ServiceId('ledger'),
            '2026.1',
            new Revision(3),
            UtcTimestamp::parse('2026-12-13T00:00:00Z'),
            UtcTimestamp::parse('2026-12-14T00:00:00Z'),
            [TransportKind::Message],
            [],
            [],
            [],
            [new \Gemvc\Mesh\Contracts\Identity\TrustAnchor(new KeyId('issuer-1'), 'RS256', new PublicMaterial("-----BEGIN PUBLIC KEY-----\nMIIB\n-----END PUBLIC KEY-----\n"))],
        );

        self::assertSame(2, $definition->manifestVersion);
        self::assertSame(3, $definition->revision->value);
        self::assertSame([], (new DocumentationDescriptorSet([]))->descriptors);
    }

    public function testManifestVersion3IsStillRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        new ServiceDefinition(
            3,
            new NetworkId('acme'),
            new ServiceId('ledger'),
            '2026.1',
            new Revision(1),
            UtcTimestamp::parse('2026-12-13T00:00:00Z'),
            UtcTimestamp::parse('2026-12-14T00:00:00Z'),
            [TransportKind::Http],
            [],
            [],
            [],
            [new \Gemvc\Mesh\Contracts\Identity\TrustAnchor(new KeyId('issuer-1'), 'RS256', new PublicMaterial("-----BEGIN PUBLIC KEY-----\nMIIB\n-----END PUBLIC KEY-----\n"))],
        );
    }

    public function testEmptyFederatedDocumentRemainsRejected(): void
    {
        $this->expectException(InvalidContractException::class);
        new FederatedDocument([], UtcTimestamp::parse('2026-12-14T00:00:00Z'));
    }

    public function testFederatedDocumentKeepsSeparateServices(): void
    {
        $catalog = new FederatedDocument(
            [
                new \Gemvc\Mesh\Contracts\Documentation\ServiceDocument(
                    new ServiceId('ledger'),
                    new SchemaDocument('application/vnd.oai.openapi+json', '{"openapi":"3.1.0","info":{"title":"Ledger","version":"2026.1"},"paths":{}}'),
                    '2026.1',
                ),
                new \Gemvc\Mesh\Contracts\Documentation\ServiceDocument(
                    new ServiceId('catalog'),
                    new SchemaDocument('application/vnd.oai.openapi+json', '{"openapi":"3.1.0","info":{"title":"Catalog","version":"1.0.0"},"paths":{}}'),
                    '1.0.0',
                ),
            ],
            UtcTimestamp::parse('2026-12-14T00:00:00Z'),
        );

        self::assertCount(2, $catalog->services);
        self::assertSame('ledger', $catalog->services[0]->serviceId->value);
        self::assertSame('catalog', $catalog->services[1]->serviceId->value);
    }

    public function testOneDescriptorPerServiceId(): void
    {
        $first = new DocumentationDescriptor(new ServiceId('ledger'), '/docs/openapi.json', '2026.1', '3.1.0');
        $second = new DocumentationDescriptor(new ServiceId('catalog'), '/docs/openapi.json', '1.0.0', '3.1.0');

        self::assertCount(2, (new DocumentationDescriptorSet([$first, $second]))->descriptors);

        $this->expectException(InvalidContractException::class);
        new DocumentationDescriptorSet([$first, $first]);
    }

    public function testUnknownFieldAndOtherVisibilityAreRejected(): void
    {
        $base = [
            'descriptor_version' => 1,
            'service_id' => 'ledger',
            'path' => '/docs/openapi.json',
            'api_version' => '2026.1',
            'openapi_version' => '3.1.0',
        ];

        try {
            DocumentationDescriptor::fromArray($base + ['token' => 'secret']);
            self::fail('A credential field was accepted.');
        } catch (InvalidContractException) {
        }

        try {
            DocumentationDescriptor::fromArray($base + ['visibility' => 'user']);
            self::fail('A user visibility was accepted.');
        } catch (InvalidContractException) {
        }

        $this->expectException(InvalidContractException::class);
        DocumentationDescriptor::fromArray(['descriptor_version' => 2] + $base);
    }

    #[DataProvider('unsafePaths')]
    public function testUnsafePathsAreRejected(string $path): void
    {
        $this->expectException(InvalidContractException::class);
        new DocumentationDescriptor(new ServiceId('ledger'), $path, '2026.1', '3.1.0');
    }

    /** @return array<string, array{string}> */
    public static function unsafePaths(): array
    {
        return [
            'absolute https' => ['https://evil.example/openapi.json'],
            'absolute http' => ['http://evil.example/docs'],
            'network path' => ['//evil.example/docs'],
            'userinfo' => ['https://user:pass@evil.example/docs'],
            'credentials in path' => ['/user:pass@evil/docs'],
            'query' => ['/docs/openapi.json?token=1'],
            'fragment' => ['/docs/openapi.json#section'],
            'traversal parent' => ['/docs/../../etc/passwd'],
            'traversal dot' => ['/docs/./openapi.json'],
            'encoded parent' => ['/docs/%2e%2e/openapi.json'],
            'encoded slash' => ['/docs/%2fopenapi.json'],
            'double encoding' => ['/docs/%252e%252e/openapi.json'],
            'backslash' => ['/docs\\openapi.json'],
            'unc' => ['\\\\evil\\share\\openapi.json'],
            'nul' => ["/docs/openapi.json\0"],
            'newline' => ["/docs/openapi.json\n"],
            'missing slash' => ['docs/openapi.json'],
            'space' => ['/docs/open api.json'],
            'empty' => [''],
            'root only' => ['/'],
            'trailing slash' => ['/docs/'],
            'double slash' => ['/docs//openapi.json'],
            'bare query' => ['?token=1'],
            'path newline' => ["/docs/openapi.json\n"],
            'path carriage return' => ["/docs/openapi.json\r"],
        ];
    }

    public function testNestedDocumentationPathAndLengthBoundary(): void
    {
        $nested = new DocumentationDescriptor(new ServiceId('ledger'), '/docs/v1/openapi.json', '2026.1', '3.1.0');
        self::assertSame('/docs/v1/openapi.json', $nested->path);

        $max = '/' . str_repeat('a', 200);
        self::assertSame($max, (new DocumentationDescriptor(new ServiceId('ledger'), $max, '2026.1', '3.1.0'))->path);

        $this->expectException(InvalidContractException::class);
        new DocumentationDescriptor(new ServiceId('ledger'), '/' . str_repeat('a', 201), '2026.1', '3.1.0');
    }

    public function testVersionAndFingerprintRejectControlCharacters(): void
    {
        $fingerprint = str_repeat('ab', 32);
        $samples = [
            ["2026.1\n", '3.1.0', null],
            ["2026.1\r", '3.1.0', null],
            ["2026.1\0", '3.1.0', null],
            ['2026.1', "3.1.0\n", null],
            ['2026.1', "3.1.0\r", null],
            ['2026.1', "3.1.0\0", null],
            ['2026.1', '3.1.0', $fingerprint . "\n"],
            ['2026.1', '3.1.0', $fingerprint . "\r"],
            ['2026.1', '3.1.0', $fingerprint . "\0"],
        ];
        $rejected = 0;
        foreach ($samples as [$apiVersion, $openapiVersion, $digest]) {
            try {
                new DocumentationDescriptor(
                    new ServiceId('ledger'),
                    '/docs/openapi.json',
                    $apiVersion,
                    $openapiVersion,
                    DocumentationVisibility::Workload,
                    $digest,
                );
                self::fail('A control character was accepted.');
            } catch (InvalidContractException) {
                $rejected++;
            }
        }
        self::assertSame(count($samples), $rejected);
    }

    public function testOpenApiVersionIsAtMost64Bytes(): void
    {
        $exact = '3.' . str_repeat('1', 30) . '.' . str_repeat('2', 31);
        self::assertSame(64, strlen($exact));
        $accepted = new DocumentationDescriptor(new ServiceId('ledger'), '/docs/openapi.json', '2026.1', $exact);
        self::assertSame($exact, $accepted->openapiVersion);

        try {
            new DocumentationDescriptor(new ServiceId('ledger'), '/docs/openapi.json', '2026.1', $exact . '9');
            self::fail('A 65-byte OpenAPI version was accepted.');
        } catch (InvalidContractException) {
        }

        $this->expectException(InvalidContractException::class);
        new DocumentationDescriptor(
            new ServiceId('ledger'),
            '/docs/openapi.json',
            '2026.1',
            '3.' . str_repeat('1', 10000) . '.0',
        );
    }

    public function testDescriptorListRejectsMalformedCollections(): void
    {
        $descriptor = new DocumentationDescriptor(new ServiceId('ledger'), '/docs/openapi.json', '2026.1', '3.1.0');
        self::assertSame([], (new DocumentationDescriptorSet([]))->descriptors);
        self::assertCount(1, (new DocumentationDescriptorSet([$descriptor]))->descriptors);

        $malformed = [
            ['ledger' => $descriptor],
            [null],
            ['ledger'],
            [1],
            [new \stdClass()],
        ];
        $rejected = 0;
        foreach ($malformed as $values) {
            try {
                new DocumentationDescriptorSet($values);
                self::fail('A malformed descriptor list was accepted.');
            } catch (InvalidContractException) {
                $rejected++;
            }
        }
        self::assertSame(count($malformed), $rejected);
    }
}
