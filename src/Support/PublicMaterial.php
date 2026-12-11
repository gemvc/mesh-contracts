<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Support;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Text that is allowed to appear in a distributed registry record.
 *
 * The constructor rejects an empty value and any text that lexically contains a PEM private key.
 * That check is not cryptographic validation and does not prove the text is a public key.
 * A future identity implementation must parse the material with a cryptographic library and
 * reject anything that is not a public key or certificate.
 * Private keys must never be published.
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
