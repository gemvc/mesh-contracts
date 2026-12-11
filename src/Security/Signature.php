<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Security;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;
use Gemvc\Mesh\Contracts\Identity\KeyId;

/**
 * A detached JWS (RFC 7515) whose payload is carried separately on {@see SignedDocument}.
 *
 * Three representations stay distinct:
 * - `detachedJws` is the complete compact form `BASE64URL(header)..BASE64URL(signature)`.
 * - {@see encodedSignature()} is only the third segment, the encoded signature.
 * - Raw signature bytes are the base64url decoding of that segment. This object does not store or decode them.
 *   A future cryptographic adapter decodes them when it verifies.
 *
 * The algorithm id is whatever the header `alg` says. RS256 is the first implementation choice, not a fixed enum.
 * Checking this structure is not signature verification.
 */
final readonly class Signature
{
    public function __construct(
        public KeyId $keyId,
        public string $algorithm,
        public string $detachedJws,
    ) {
        if ($algorithm === '' || strlen($algorithm) > 32) {
            throw new InvalidContractException('Signature algorithm id must be 1 to 32 characters.');
        }
        if (preg_match('#^[A-Za-z0-9_-]+\.\.[A-Za-z0-9_-]+$#', $detachedJws) !== 1) {
            throw new InvalidContractException('Signature must be a detached JWS compact serialization (header..signature).');
        }
        [$headerSegment, $signatureSegment] = explode('..', $detachedJws, 2);
        if ($signatureSegment === '') {
            throw new InvalidContractException('Detached JWS signature segment must not be empty.');
        }
        $headerJson = self::base64UrlDecode($headerSegment);
        $header = json_decode($headerJson, true, 8);
        if (!is_array($header) || array_is_list($header)) {
            throw new InvalidContractException('Detached JWS header must be a JSON object.');
        }
        if (($header['alg'] ?? null) !== $algorithm || ($header['kid'] ?? null) !== $keyId->value) {
            throw new InvalidContractException('Detached JWS header alg and kid must match the signature fields.');
        }
    }

    /** Encoded signature segment. Not the raw bytes and not the full detached JWS. */
    public function encodedSignature(): string
    {
        $segments = explode('..', $this->detachedJws, 2);

        return $segments[1];
    }

    private static function base64UrlDecode(string $segment): string
    {
        $padding = strlen($segment) % 4;
        if ($padding > 0) {
            $segment .= str_repeat('=', 4 - $padding);
        }
        $decoded = base64_decode(strtr($segment, '-_', '+/'), true);
        if ($decoded === false) {
            throw new InvalidContractException('Detached JWS header is not base64url.');
        }

        return $decoded;
    }
}
