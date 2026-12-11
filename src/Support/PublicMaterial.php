<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Support;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Public key or certificate bytes that are safe to put in a registry record.
 * The lexical check rejects PEM private keys. It does not perform cryptography.
 */
final readonly class PublicMaterial
{
    public string $value;

    public function __construct(string $value)
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            throw new InvalidContractException('Public key material must not be empty.');
        }
        if (preg_match('/PRIVATE[ ]KEY/i', $value) === 1) {
            throw new InvalidContractException('Private keys must not be placed in distributed records.');
        }
        $this->value = $trimmed;
    }
}
