<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver;

use Boson\Component\CpuInfo\ArchitectureInterface;

interface VendorDriverInterface
{
    /**
     * Returns the vendor of the CPU,
     * or {@see null} in case of it is unknown.
     *
     * @return non-empty-string|null
     */
    public function tryGetVendor(ArchitectureInterface $arch): ?string;
}
