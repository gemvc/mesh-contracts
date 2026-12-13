<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\CredentialId;
use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Identity\KeyId;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Support\UtcTimestamp;

/**
 * Issuer-authorized permission for one member credential to mint user-delegation statements.
 *
 * Holding this object is not cryptographic verification. Verify the SignedDocument first.
 * Local configuration cannot construct a trusted grant; only an issuer signature can.
 * Empty destination or operation allowlists authorize no Mesh hop.
 */
final readonly class DelegatorGrant
{
    public const VERSION = 1;

    public const DEFAULT_MAX_TTL_SECONDS = 60;

    public const ABSOLUTE_MAX_TTL_SECONDS = 300;

    public const REQUIRED_MAX_HOP_LIMIT = 0;

    /** @var list<string> */
    public array $trustedUserIssuers;

    /** @var list<string> */
    public array $maxPermissions;

    /** @var list<string> */
    public array $allowedDestinationServices;

    /** @var list<string> */
    public array $allowedOperations;

    /**
     * @param list<string> $trustedUserIssuers
     * @param list<string> $maxPermissions
     * @param list<string> $allowedDestinationServices
     * @param list<string> $allowedOperations
     */
    public function __construct(
        public GrantId $grantId,
        public int $grantVersion,
        public NetworkId $networkId,
        public CredentialId $subjectCredentialId,
        public ServiceId $subjectServiceId,
        public InstanceId $subjectInstanceId,
        public KeyId $subjectPublicKeyId,
        public KeyId $issuerKeyId,
        array $trustedUserIssuers,
        array $maxPermissions,
        array $allowedDestinationServices,
        array $allowedOperations,
        public TenantRestriction $tenant,
        public int $maxTtlSeconds,
        public int $maxHopLimit,
        public UtcTimestamp $notBefore,
        public UtcTimestamp $notAfter,
    ) {
        if ($grantVersion !== self::VERSION) {
            throw new InvalidContractException('Only delegator grant version 1 is defined.');
        }
        if ($issuerKeyId->value === $subjectPublicKeyId->value) {
            throw new InvalidContractException('Grant issuer key id must not be the member public key id.');
        }
        $issuers = DelegationRules::uniqueNonEmpty(
            $trustedUserIssuers,
            DelegationRules::userIssuer(...),
            'Trusted user issuer',
        );
        if ($issuers === []) {
            throw new InvalidContractException('A grant requires at least one trusted user issuer.');
        }
        $permissions = DelegationRules::uniqueNonEmpty(
            $maxPermissions,
            static fn (string $permission): string => DelegationRules::permission($permission, 'Grant permission'),
            'Grant permission',
        );
        if ($permissions === []) {
            throw new InvalidContractException('A grant requires at least one maximum permission.');
        }
        $this->trustedUserIssuers = $issuers;
        $this->maxPermissions = $permissions;
        $this->allowedDestinationServices = DelegationRules::uniqueNonEmpty(
            $allowedDestinationServices,
            static fn (string $service): string => (new ServiceId($service))->value,
            'Destination service',
        );
        $this->allowedOperations = DelegationRules::uniqueNonEmpty(
            $allowedOperations,
            DelegationRules::operation(...),
            'Operation',
        );
        if ($maxTtlSeconds < 1 || $maxTtlSeconds > self::ABSOLUTE_MAX_TTL_SECONDS) {
            throw new InvalidContractException('Grant max TTL must be 1 to ' . self::ABSOLUTE_MAX_TTL_SECONDS . ' seconds.');
        }
        if ($maxHopLimit !== self::REQUIRED_MAX_HOP_LIMIT) {
            throw new InvalidContractException('Grant max hop limit must be 0 in this contract version.');
        }
        if (!$notAfter->isAfter($notBefore)) {
            throw new InvalidContractException('Grant notAfter must be later than notBefore.');
        }
    }

    public function covers(UtcTimestamp $now): bool
    {
        return !$now->isBefore($this->notBefore) && $now->isBefore($this->notAfter);
    }

    public function authorizesDestination(ServiceId $destination): bool
    {
        return in_array($destination->value, $this->allowedDestinationServices, true);
    }

    public function authorizesOperation(string $apiService, string $apiMethod): bool
    {
        return in_array($apiService . '.' . $apiMethod, $this->allowedOperations, true);
    }

    /**
     * @param list<string> $scope
     */
    public function authorizesScope(array $scope): bool
    {
        return $scope !== [] && DelegationRules::isSubset($scope, $this->maxPermissions);
    }

    public function trustsUserIssuer(string $issuer): bool
    {
        return in_array($issuer, $this->trustedUserIssuers, true);
    }

    public function canonicalJson(): string
    {
        return DelegationRules::canonicalJson([
            'allowed_destination_services' => $this->allowedDestinationServices,
            'allowed_operations' => $this->allowedOperations,
            'grant_id' => $this->grantId->value,
            'grant_version' => $this->grantVersion,
            'issuer_key_id' => $this->issuerKeyId->value,
            'max_hop_limit' => $this->maxHopLimit,
            'max_permissions' => $this->maxPermissions,
            'max_tenant' => $this->tenant->wireValue(),
            'max_ttl_seconds' => $this->maxTtlSeconds,
            'network_id' => $this->networkId->value,
            'not_after' => DelegationRules::formatTimestamp($this->notAfter),
            'not_before' => DelegationRules::formatTimestamp($this->notBefore),
            'subject_credential_id' => $this->subjectCredentialId->value,
            'subject_instance_id' => $this->subjectInstanceId->value,
            'subject_public_key_id' => $this->subjectPublicKeyId->value,
            'subject_service_id' => $this->subjectServiceId->value,
            'trusted_user_issuers' => $this->trustedUserIssuers,
        ]);
    }
}
