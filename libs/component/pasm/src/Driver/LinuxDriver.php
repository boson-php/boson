<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver;

use Boson\Component\Pasm\Driver\Memory\UnixMemory;

final class LinuxDriver extends MemoryDriver
{
    public bool $isSupported {
        get => \PHP_OS_FAMILY === 'Linux';
    }

    public function __construct()
    {
        parent::__construct(UnixMemory::createForLinux());
    }
}
