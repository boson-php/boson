<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Architecture\Factory;

use Boson\Component\CpuInfo\ArchitectureInterface;

/**
 * Creates a CPU architecture.
 */
interface ArchitectureFactoryInterface
{
    public function createArchitecture(): ArchitectureInterface;
}
