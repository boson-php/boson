<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver;

use Boson\Component\CpuInfo\ArchitectureInterface;

/**
 * Returns the machine name (like "x86_64" or "arm64") as the vendor.
 *
 * @deprecated the machine name is the architecture, not the vendor,
 *             so the driver is not used by default anymore
 */
final readonly class GenericDriver implements VendorDriverInterface
{
    /**
     * @return non-empty-string
     */
    public function tryGetVendor(ArchitectureInterface $arch): string
    {
        /** @var non-empty-string */
        return \php_uname('m');
    }
}
