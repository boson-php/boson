<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver;

use Boson\Component\Pasm\Driver\Memory\WindowsMemory;

/**
 * Windows driver for executing and compiling assembly (machine) code.
 */
final class WindowsDriver extends MemoryDriver
{
    public bool $isSupported {
        get => \PHP_OS_FAMILY === 'Windows';
    }

    public function __construct()
    {
        parent::__construct(new WindowsMemory());
    }
}
