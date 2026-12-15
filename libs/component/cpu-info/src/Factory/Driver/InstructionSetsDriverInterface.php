<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver;

use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\InstructionSetInterface;

interface InstructionSetsDriverInterface
{
    /**
     * Returns the supported instruction sets,
     * or {@see null} in case of they are unknown.
     *
     * @return iterable<array-key, InstructionSetInterface>|null
     */
    public function tryGetInstructionSets(ArchitectureInterface $arch): ?iterable;
}
