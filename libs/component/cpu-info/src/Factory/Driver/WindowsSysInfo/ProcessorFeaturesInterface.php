<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\WindowsSysInfo;

/**
 * Checks the processor features of Windows.
 *
 * @internal this is an internal library interface, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo
 */
interface ProcessorFeaturesInterface
{
    /**
     * Returns {@see null} if the features cannot be checked
     * (like on any OS except Windows).
     *
     * @param int<0, 4294967295> $feature The "PF_*" constant
     */
    public function isPresent(int $feature): ?bool;
}
