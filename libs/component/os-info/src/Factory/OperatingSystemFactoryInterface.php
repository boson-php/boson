<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory;

use Boson\Component\OsInfo\OperatingSystem;

/**
 * Creates the information about an operating system.
 */
interface OperatingSystemFactoryInterface
{
    public function createOperatingSystem(): OperatingSystem;
}
