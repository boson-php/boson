<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider\Tests\Stub;

use Psr\Clock\ClockInterface;

/**
 * Always returns the given time.
 */
final readonly class FrozenClock implements ClockInterface
{
    public function __construct(
        private \DateTimeImmutable $now,
    ) {}

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
