<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests\Stub;

use Boson\Component\Pasm\Driver\MemoryDriver;

/**
 * Memory driver, which is supported everywhere.
 */
final class TestingMemoryDriver extends MemoryDriver
{
    public bool $isSupported {
        get => true;
    }
}
