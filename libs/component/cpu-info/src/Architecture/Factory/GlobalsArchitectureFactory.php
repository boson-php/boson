<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Architecture\Factory;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\ArchitectureInterface;

/**
 * Returns the architecture of the {@see Architecture::createFromGlobals()},
 * so it is detected once per process.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo
 */
final readonly class GlobalsArchitectureFactory implements ArchitectureFactoryInterface
{
    public function createArchitecture(): ArchitectureInterface
    {
        return Architecture::createFromGlobals();
    }
}
