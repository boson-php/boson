<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Stub;

use Boson\Component\CpuInfo\Factory\Driver\Sysctl\SysctlInterface;

final readonly class InMemorySysctl implements SysctlInterface
{
    public function __construct(
        /**
         * The raw bytes of the values by their keys.
         *
         * @var array<non-empty-string, string>
         */
        private array $values = [],
    ) {}

    public function read(string $key): ?string
    {
        return $this->values[$key] ?? null;
    }
}
