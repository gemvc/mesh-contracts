<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Support\Identifier;

/**
 * Tenant constraint on a grant.
 *
 * Unrestricted does **not** mean any tenant is authorized. It means the grant forbids a tenant
 * claim on statements. Resource ownership remains an application check either way.
 */
final readonly class TenantRestriction
{
    private function __construct(
        public bool $allowsTenantClaim,
        public ?string $exactTenant,
    ) {
    }

    public static function none(): self
    {
        return new self(false, null);
    }

    public static function exact(string $tenant): self
    {
        return new self(true, Identifier::assert($tenant, 'Tenant'));
    }

    public function accepts(?string $statementTenant): bool
    {
        if (!$this->allowsTenantClaim) {
            return $statementTenant === null;
        }

        return $statementTenant === $this->exactTenant;
    }

    public function wireValue(): ?string
    {
        return $this->exactTenant;
    }

    public static function fromWire(?string $maxTenant): self
    {
        if ($maxTenant === null) {
            return self::none();
        }
        if ($maxTenant === '') {
            throw new InvalidContractException('Grant max_tenant, when set, must be non-empty.');
        }

        return self::exact($maxTenant);
    }
}
