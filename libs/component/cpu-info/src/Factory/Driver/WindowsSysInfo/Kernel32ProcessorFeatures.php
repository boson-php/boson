<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\WindowsSysInfo;

use FFI\Env\Runtime;
use FFI\Exception as FFIException;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo
 */
final class Kernel32ProcessorFeatures implements ProcessorFeaturesInterface
{
    private Kernel32 $kernel32 {
        get => $this->kernel32 ??= new Kernel32();
    }

    public function isPresent(int $feature): ?bool
    {
        if (!Runtime::isAvailable()) {
            return null;
        }

        try {
            return $this->kernel32->IsProcessorFeaturePresent($feature);
        } catch (FFIException) {
            return null;
        }
    }
}
