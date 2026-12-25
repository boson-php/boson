<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

/**
 * Calls the given function when it is destroyed.
 */
final readonly class DestructibleService
{
    /**
     * @param \Closure(): void $onDestruct
     */
    public function __construct(
        private \Closure $onDestruct,
    ) {}

    public function __destruct()
    {
        ($this->onDestruct)();
    }
}
