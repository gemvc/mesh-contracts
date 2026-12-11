<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Support;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/** An instant whose offset is zero. Stored normalized to the UTC timezone. */
final readonly class UtcTimestamp
{
    public \DateTimeImmutable $instant;

    public function __construct(\DateTimeImmutable $instant)
    {
        if ($instant->getOffset() !== 0) {
            throw new InvalidContractException('Timestamps must use a UTC offset of zero.');
        }
        $this->instant = $instant->setTimezone(new \DateTimeZone('UTC'));
    }

    public static function parse(string $iso8601): self
    {
        $parsed = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $iso8601);
        if ($parsed === false) {
            throw new InvalidContractException('Timestamp must be ISO-8601 with a timezone designator.');
        }

        return new self($parsed);
    }

    public function isAfter(self $other): bool
    {
        return $this->instant > $other->instant;
    }

    public function isBefore(self $other): bool
    {
        return $this->instant < $other->instant;
    }
}
