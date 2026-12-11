<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\WindowsSysInfo;

use FFI\Env\Runtime;
use FFI\Exception as FFIException;

/**
 * Checks the processor features using the kernel32 library,
 * the unavailable library (like on any OS except Windows)
 * checks nothing.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo
 */
final class Kernel32ProcessorFeatures implements ProcessorFeaturesInterface
{
    /**
     * The library is loaded on the first check.
     */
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
