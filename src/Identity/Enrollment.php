<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Identity;

use Gemvc\Mesh\Contracts\Exception\MembershipRejected;
use Gemvc\Mesh\Contracts\Security\Signature;

/**
 * Authorized enrollment and renewal.
 *
 * Consumers: a joining node.
 * Implementations: an operator signer, later a SPIRE adapter. Not this package.
 * The proof signature covers the challenge. The private key never enters this method as a value.
 *
 * @throws MembershipRejected when the proof, challenge, or operator decision fails
 */
interface Enrollment
{
    public function enroll(EnrollmentRequest $request, Signature $proofOfPossession): MembershipCredential;

    public function renew(RenewalRequest $request, Signature $proofOfPossession): MembershipCredential;
}
