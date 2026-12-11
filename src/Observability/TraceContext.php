<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Observability;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Propagation only. Span start, end, and export stay on `Gemvc\Core\Apm\ApmInterface` in gemvc/apm-contracts.
 * This package does not depend on that interface and does not define a second tracer.
 * Adapters copy `traceId` from `ApmInterface::getTraceId()` when APM is present.
 */
final readonly class TraceContext
{
    public function __construct(
        public string $traceId,
        public ?string $spanId,
        public ?string $correlationId,
    ) {
        self::assertHex($traceId, 32, 'trace id');
        if ($spanId !== null) {
            self::assertHex($spanId, 16, 'span id');
        }
        if ($correlationId !== null && preg_match('/^[A-Za-z0-9._:-]{1,128}$/', $correlationId) !== 1) {
            throw new InvalidContractException('Correlation id is invalid.');
        }
    }

    private static function assertHex(string $value, int $length, string $label): void
    {
        if (preg_match('/^[a-f0-9]{' . $length . '}$/', $value) !== 1) {
            throw new InvalidContractException($label . ' must be ' . $length . ' lowercase hex characters.');
        }
    }
}
