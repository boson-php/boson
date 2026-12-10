<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests\Stub;

use Boson\Component\Pasm\Driver\DriverInterface;

/**
 * Driver which does not execute anything, but records the compiled code.
 */
final class TestingDriver implements DriverInterface
{
    /**
     * @var list<array{string, string}>
     */
    public private(set) array $compiled = [];

    public function __construct(
        public readonly bool $isSupported,
    ) {}

    public function compile(string $signature, string $code): callable
    {
        $this->compiled[] = [$signature, $code];

        return static fn(): string => $code;
    }
}
