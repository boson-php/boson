<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\Sysctl;

/**
 * Reads the system information of macOS and BSD by its name.
 *
 * @internal this is an internal library interface, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo
 */
interface SysctlInterface
{
    /**
     * Returns the raw bytes of the value, or {@see null} if the key
     * does not exist or the sysctl is not available.
     *
     * @param non-empty-string $key
     */
    public function read(string $key): ?string;
}
