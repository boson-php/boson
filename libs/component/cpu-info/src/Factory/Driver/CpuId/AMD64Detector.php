<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\CpuId;

use Boson\Component\CpuInfo\ArchitectureInterface;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo\Factory\Driver
 */
abstract readonly class AMD64Detector implements DetectorInterface
{
    public function isSupported(ArchitectureInterface $arch): bool
    {
        return NativeAmd64::isSupported($arch);
    }
}
