<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

use Symfony\Contracts\Service\ResetInterface;

/**
 * Counts its resets and passes them to the inner service, if there is one.
 */
final class ResettableService implements ResetInterface
{
    public int $resets = 0;

    public function __construct(
        private readonly ?ResetInterface $inner = null,
    ) {}

    public function reset(): void
    {
        ++$this->resets;
        $this->inner?->reset();
    }
}
