<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Security\SignedDocument;

/**
 * Data container for an issued or renewed membership.
 *
 * This object is not proof of authenticity. Consumers must verify `document`
 * with their trusted issuer before trusting `credential`.
 *
 * Implementations must make `document->payloadJson` the canonical payload of `credential`.
 * This constructor does not re-encode the credential and does not check the signature.
 *
 * Holding `credential` does not establish possession of the member private key.
 */
final readonly class EnrollmentResult
{
    public function __construct(
        public MembershipCredential $credential,
        public SignedDocument $document,
    ) {
    }
}
