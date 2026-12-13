<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Identity\CredentialId;
use Gemvc\Mesh\Contracts\Support\Identifier;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Issuer-signed grant revocation payload. Not a membership {@see \Gemvc\Mesh\Contracts\Identity\RevocationRecord}.
 * Holding this object is not verification.
 */
final readonly class DelegatorGrantRevoke
{
    public const KIND = 'delegator_grant_revoke';

    public function __construct(
        public string $serial,
        public GrantId $grantId,
        public CredentialId $subjectCredentialId,
        public UtcTimestamp $effectiveAt,
    ) {
        Identifier::assert($serial, 'Grant revocation serial');
    }

    public function appliesTo(DelegatorGrant $grant): bool
    {
        return $this->grantId->value === $grant->grantId->value
            && $this->subjectCredentialId->value === $grant->subjectCredentialId->value;
    }

    public function canonicalJson(): string
    {
        return DelegationRules::canonicalJson([
            'effective_at' => DelegationRules::formatTimestamp($this->effectiveAt),
            'grant_id' => $this->grantId->value,
            'kind' => self::KIND,
            'serial' => $this->serial,
            'subject_credential_id' => $this->subjectCredentialId->value,
        ]);
    }
}
