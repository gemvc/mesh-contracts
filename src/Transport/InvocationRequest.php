<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Transport;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Observability\TraceContext;
use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;
use Gemvc\Mesh\Contracts\Routing\LogicalRoute;
use Gemvc\Mesh\Contracts\Security\DelegatedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedWorkloadContext;

/**
 * One synchronous call. Headers are unverified. The subject, when present, is a verified type.
 * `deadlineSeconds` is the caller's budget, not a retry policy.
 */
final readonly class InvocationRequest
{
    /** @param array<string, string> $query */
    public function __construct(
        public LogicalRoute $route,
        public HeaderMap $headers,
        public array $query,
        public ApplicationPayload $payload,
        public float $deadlineSeconds,
        public VerifiedUserContext|VerifiedWorkloadContext|DelegatedUserContext|null $subject,
        public ?TraceContext $trace,
    ) {
        if (!is_finite($deadlineSeconds) || $deadlineSeconds <= 0 || $deadlineSeconds > 120) {
            throw new InvalidContractException('Deadline must be a finite number greater than 0 and at most 120 seconds.');
        }
        $headers->rejectPayloadMetadata();
        if ($payload->size() > 1048576) {
            throw new InvalidContractException('Invocation body must be at most 1 MiB.');
        }
        foreach ($query as $name => $value) {
            if (preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $name) !== 1) {
                throw new InvalidContractException('Query parameter name is invalid.');
            }
            if (preg_match("/[\\r\\n]/", $value) === 1) {
                throw new InvalidContractException('Query parameter value is invalid.');
            }
        }
    }
}
