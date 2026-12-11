<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Messaging;

/**
 * Evidence the adapter accepted a command or an event.
 * It is not evidence that a consumer finished a business write.
 */
final readonly class PublishReceipt
{
    public function __construct(
        public string $id,
        public DeliveryGuarantee $guarantee,
    ) {
        \Gemvc\Mesh\Contracts\Support\Identifier::assert($id, 'Receipt id');
    }
}
