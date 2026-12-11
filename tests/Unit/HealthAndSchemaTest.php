<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Tests\Unit;

use Gemvc\Mesh\Contracts\Documentation\SchemaDocument;
use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Health\HealthObservation;
use Gemvc\Mesh\Contracts\Health\HealthStatus;
use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Messaging\DeliveryGuarantee;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;
use PHPUnit\Framework\TestCase;

final class HealthAndSchemaTest extends TestCase
{
    public function testHealthExpiryMustBeLaterThanObservation(): void
    {
        $this->expectException(InvalidContractException::class);
        $at = UtcTimestamp::parse('2026-12-11T12:00:00Z');
        new HealthObservation(
            new InstanceId('agg-1'),
            new InstanceId('pay-1'),
            HealthStatus::Ready,
            $at,
            $at,
        );
    }

    public function testSchemaRejectsPhpSource(): void
    {
        $this->expectException(InvalidContractException::class);
        new SchemaDocument('application/json', '{"note":"<?php echo 1; ?>"}');
    }

    public function testDeliveryGuaranteeHasNoExactlyOnceBusinessValue(): void
    {
        $names = array_map(static fn (DeliveryGuarantee $case): string => $case->value, DeliveryGuarantee::cases());

        self::assertSame(['at_most_once', 'at_least_once'], $names);
    }
}
