<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver;

use Boson\Component\Pasm\ExecutorInterface;

interface DriverInterface extends ExecutorInterface
{
    public bool $isSupported {
        get;
    }
}
