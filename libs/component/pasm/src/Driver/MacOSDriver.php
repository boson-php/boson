<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver;

use Boson\Component\Pasm\Driver\Memory\UnixMemory;

/**
 * MacOS driver for executing and compiling assembly (machine) code.
 *
 * Note: The driver does not invalidate the instruction cache and does not
 *       request the `MAP_JIT` mapping, so the code executed on the Apple
 *       Silicon (AArch64) under the hardened runtime may fail.
 */
final class MacOSDriver extends MemoryDriver
{
    public bool $isSupported {
        get => \PHP_OS_FAMILY === 'Darwin';
    }

    public function __construct()
    {
        parent::__construct(UnixMemory::createForMacOS());
    }
}
