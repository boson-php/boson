<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider\Tests\Stub;

use Psr\Clock\ClockInterface;

/**
 * A clock that always returns the same instant.
 */
final readonly class FrozenClock implements ClockInterface
{
    public function __construct(
        private \DateTimeImmutable $now,
    ) {}

    #[\Override]
    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
