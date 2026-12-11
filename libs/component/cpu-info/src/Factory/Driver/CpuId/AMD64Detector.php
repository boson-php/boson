<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\CpuId;

use Boson\Component\CpuInfo\ArchitectureInterface;

abstract readonly class AMD64Detector implements DetectorInterface
{
    public function isSupported(ArchitectureInterface $arch): bool
    {
        return NativeAmd64::isSupported($arch);
    }
}
