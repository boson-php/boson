<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\CpuId;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\ArchitectureInterface;

abstract readonly class AMD64Detector implements DetectorInterface
{
    /**
     * The given architecture may be overridden by the environment
     * (like the "BOSON_CPU_ARCH" variable), so the machine of the
     * process is also checked: the x86-64 code kills the process
     * on another CPU, and there is no way to handle it.
     */
    public function isSupported(ArchitectureInterface $arch): bool
    {
        return $arch->is(Architecture::Amd64)
            && self::isNativeAmd64();
    }

    /**
     * The 32-bit PHP cannot execute the 64-bit code even on the x86-64 CPU.
     */
    private static function isNativeAmd64(): bool
    {
        $machine = \php_uname('m');

        if (\PHP_INT_SIZE !== 8 || $machine === '') {
            return false;
        }

        return Architecture::tryFrom($machine)?->is(Architecture::Amd64) === true;
    }
}
