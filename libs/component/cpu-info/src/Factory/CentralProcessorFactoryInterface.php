<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory;

use Boson\Component\CpuInfo\CentralProcessor;

/**
 * Creates the information about a central processor.
 */
interface CentralProcessorFactoryInterface
{
    public function createCentralProcessor(): CentralProcessor;
}
