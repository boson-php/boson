<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver;

use Boson\Component\CpuInfo\ArchitectureInterface;

interface CoresDriverInterface
{
    /**
     * Returns the number of physical cores,
     * or {@see null} in case of it is unknown.
     *
     * @return int<1, max>|null
     */
    public function tryGetCores(ArchitectureInterface $arch): ?int;
}
