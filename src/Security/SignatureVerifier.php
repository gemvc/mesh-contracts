<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\MembershipRejected;
use Gemvc\Mesh\Contracts\Identity\TrustAnchor;

/**
 * Checks a detached signature against a public trust anchor.
 *
 * Consumers: every node that accepts a manifest, membership, or registry change.
 * Implementations: the same algorithm family as {@see Signer}, verify-only.
 *
 * @throws MembershipRejected when the signature, key id, or algorithm does not match
 */
interface SignatureVerifier
{
    public function verify(SignedDocument $document, TrustAnchor $anchor): void;
}
