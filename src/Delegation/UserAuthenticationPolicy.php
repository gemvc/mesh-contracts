<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Delegation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Ingress rules for {@see \Gemvc\Mesh\Contracts\Security\UserAuthenticator}.
 *
 * A valid JWT signature is not enough. Issuer, token purpose, and intended recipient must be checked.
 * GEMVC library JWT mints no `aud` claim ({@see \Gemvc\Http\JWTToken::buildPayloadArray} in gemvc/library 5.22.4).
 * Missing audience is rejected unless {@see $allowMissingAudience} is explicitly true (legacy, reduced assurance).
 */
final readonly class UserAuthenticationPolicy
{
    /** @var list<string> */
    public array $acceptedIssuers;

    /** @var list<string> */
    public array $acceptedAudiences;

    /**
     * @param list<string> $acceptedIssuers
     * @param list<string> $acceptedAudiences
     */
    public function __construct(
        array $acceptedIssuers,
        array $acceptedAudiences,
        public bool $allowMissingAudience = false,
        public string $requiredTokenPurpose = 'access',
        public int $maxClockSkewSeconds = 60,
    ) {
        $issuers = DelegationRules::uniqueNonEmpty(
            $acceptedIssuers,
            DelegationRules::userIssuer(...),
            'Accepted user issuer',
        );
        if ($issuers === []) {
            throw new InvalidContractException('User authentication requires at least one accepted issuer.');
        }
        $audiences = DelegationRules::uniqueNonEmpty(
            $acceptedAudiences,
            static function (string $audience): string {
                if ($audience === '' || strlen($audience) > 256) {
                    throw new InvalidContractException('Accepted audience must be 1 to 256 characters.');
                }

                return $audience;
            },
            'Accepted audience',
        );
        if ($audiences === [] && !$allowMissingAudience) {
            throw new InvalidContractException('Accepted audiences are required unless a legacy missing-audience profile is explicit.');
        }
        if ($requiredTokenPurpose === '' || $requiredTokenPurpose === '*') {
            throw new InvalidContractException('Token purpose must be explicit.');
        }
        if ($maxClockSkewSeconds < 0 || $maxClockSkewSeconds > 300) {
            throw new InvalidContractException('User authentication clock skew must be 0 to 300 seconds.');
        }
        $this->acceptedIssuers = $issuers;
        $this->acceptedAudiences = $audiences;
    }
}
