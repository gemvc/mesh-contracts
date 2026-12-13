<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\CredentialId;
use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Identity\NetworkId;
use Gemvc\Mesh\Contracts\Identity\ServiceId;
use Gemvc\Mesh\Contracts\Security\VerifiedUserContext;
use Gemvc\Mesh\Contracts\Security\VerifiedWorkloadContext;

/**
 * Unsigned user-delegation payload. Compact JWS wrapping is an identity-module concern.
 * Roles are identity attributes copied from {@see VerifiedUserContext}. They are not permissions.
 */
final readonly class UserDelegationClaims
{
    public const SCHEME = 'gemvc-user-delegation-rs256';

    public const DEFAULT_TTL_SECONDS = DelegatorGrant::DEFAULT_MAX_TTL_SECONDS;

    /** @var list<string> */
    public array $roles;

    /** @var list<string> */
    public array $scope;

    /**
     * @param list<string> $roles
     * @param list<string> $scope
     */
    public function __construct(
        public GrantId $grantId,
        public NetworkId $networkId,
        public CredentialId $actorCredentialId,
        public ServiceId $actorServiceId,
        public InstanceId $actorInstanceId,
        public string $userId,
        public string $userIssuer,
        public ?string $userAudience,
        array $roles,
        public ServiceId $destinationServiceId,
        public string $apiService,
        public string $apiMethod,
        array $scope,
        public ?string $tenant,
        public int $issuedAt,
        public int $expiresAt,
        public string $tokenId,
        public string $requestBinding,
        public int $hopLimit,
        public int $sourceUserExpiresAt,
    ) {
        $this->roles = DelegationRules::uniqueNonEmpty($roles, DelegationRules::role(...), 'Delegated user role');
        if ($this->roles === []) {
            throw new InvalidContractException('Delegation must carry the verified user roles, not permission scopes.');
        }
        $this->scope = DelegationRules::uniqueNonEmpty(
            $scope,
            static fn (string $permission): string => DelegationRules::permission($permission, 'Delegated permission'),
            'Delegated permission',
        );
        if ($this->scope === []) {
            throw new InvalidContractException('Delegation requires an explicit permission scope.');
        }
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._:@-]{0,127}$/', $userId) !== 1) {
            throw new InvalidContractException('User id is empty or contains unsupported characters.');
        }
        DelegationRules::userIssuer($userIssuer);
        if ($userAudience !== null && $userAudience === '') {
            throw new InvalidContractException('User audience, when set, must be non-empty.');
        }
        DelegationRules::operation($apiService . '.' . $apiMethod);
        if ($tenant !== null) {
            \Gemvc\Mesh\Contracts\Support\Identifier::assert($tenant, 'Tenant');
        }
        if ($issuedAt < 1 || $expiresAt <= $issuedAt) {
            throw new InvalidContractException('Delegation expiresAt must be later than issuedAt.');
        }
        if ($sourceUserExpiresAt < $expiresAt) {
            throw new InvalidContractException('Delegation must not outlive the source user authorization.');
        }
        $ttl = $expiresAt - $issuedAt;
        if ($ttl < 1 || $ttl > DelegatorGrant::ABSOLUTE_MAX_TTL_SECONDS) {
            throw new InvalidContractException('Delegation TTL must be 1 to ' . DelegatorGrant::ABSOLUTE_MAX_TTL_SECONDS . ' seconds.');
        }
        if (preg_match('/^[A-Za-z0-9_-]{16,128}$/', $tokenId) !== 1) {
            throw new InvalidContractException('Delegation token id is invalid.');
        }
        if ($requestBinding === '' || strlen($requestBinding) > 512) {
            throw new InvalidContractException('Delegation request binding must be 1 to 512 characters.');
        }
        if (!str_starts_with($requestBinding, 'v2|' . DelegationBindingProfile::WorkloadOnly->value . '|')) {
            throw new InvalidContractException('Delegation statement binding must be a Profile W CanonicalBinding of the base request.');
        }
        if ($hopLimit !== DelegatorGrant::REQUIRED_MAX_HOP_LIMIT) {
            throw new InvalidContractException('Delegation hop limit must be 0 in this contract version.');
        }
    }

    public function operation(): string
    {
        return $this->apiService . '.' . $this->apiMethod;
    }

    public function fitsGrant(DelegatorGrant $grant): bool
    {
        return $this->grantId->value === $grant->grantId->value
            && $this->networkId->value === $grant->networkId->value
            && $this->actorCredentialId->value === $grant->subjectCredentialId->value
            && $this->actorServiceId->value === $grant->subjectServiceId->value
            && $this->actorInstanceId->value === $grant->subjectInstanceId->value
            && $grant->trustsUserIssuer($this->userIssuer)
            && $grant->authorizesDestination($this->destinationServiceId)
            && $grant->authorizesOperation($this->apiService, $this->apiMethod)
            && $grant->authorizesScope($this->scope)
            && $grant->tenant->accepts($this->tenant)
            && $this->hopLimit <= $grant->maxHopLimit
            && ($this->expiresAt - $this->issuedAt) <= $grant->maxTtlSeconds;
    }

    public function matchesActor(VerifiedWorkloadContext $actor): bool
    {
        return $this->networkId->value === $actor->networkId->value
            && $this->actorCredentialId->value === $actor->credentialId->value
            && $this->actorServiceId->value === $actor->serviceId->value
            && $this->actorInstanceId->value === $actor->instanceId->value;
    }

    public function userContext(): VerifiedUserContext
    {
        return new VerifiedUserContext($this->userId, $this->userIssuer, $this->roles, $this->userAudience);
    }

    public function canonicalJson(): string
    {
        return DelegationRules::canonicalJson([
            'acr' => $this->actorCredentialId->value,
            'act' => $this->actorServiceId->value,
            'ain' => $this->actorInstanceId->value,
            'aud' => $this->destinationServiceId->value,
            'bnd' => $this->requestBinding,
            'exp' => $this->expiresAt,
            'gid' => $this->grantId->value,
            'hlm' => $this->hopLimit,
            'iat' => $this->issuedAt,
            'jti' => $this->tokenId,
            'net' => $this->networkId->value,
            'op' => $this->operation(),
            'rol' => $this->roles,
            'scp' => $this->scope,
            'sub' => $this->userId,
            'sue' => $this->sourceUserExpiresAt,
            'ten' => $this->tenant,
            'uat' => $this->userAudience,
            'uis' => $this->userIssuer,
        ]);
    }
}
