<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * An end user already authenticated by {@see UserAuthenticator}.
 * User ids are strings so a non-GEMVC member can participate. GEMVC's integer user id is decimal text here.
 * There is no constructor path from {@see UnverifiedMaterial}.
 */
final readonly class VerifiedUserContext
{
    /** @param list<string> $roles */
    public function __construct(
        public string $userId,
        public string $issuer,
        public array $roles,
        public ?string $audience,
    ) {
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._:@-]{0,127}$/', $userId) !== 1) {
            throw new InvalidContractException('User id is empty or contains unsupported characters.');
        }
        if ($issuer === '' || strlen($issuer) > 256) {
            throw new InvalidContractException('User issuer must be 1 to 256 characters.');
        }
        if ($roles === []) {
            throw new InvalidContractException('A verified user needs at least one role.');
        }
        foreach ($roles as $role) {
            if ($role === '' || $role === '*') {
                throw new InvalidContractException('User roles must be explicit.');
            }
        }
        if ($audience !== null && $audience === '') {
            throw new InvalidContractException('Audience, when set, must be non-empty.');
        }
    }
}
