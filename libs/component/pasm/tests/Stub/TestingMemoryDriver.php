<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests\Stub;

use Boson\Component\Pasm\Driver\MemoryDriver;

final class TestingMemoryDriver extends MemoryDriver
{
    public bool $isSupported {
        get => true;
    }
}
