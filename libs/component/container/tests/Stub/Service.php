<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

/**
 * Note: The class is not final, because it is used as a lazy service.
 */
class Service implements ServiceInterface
{
    public string $name = 'service';
}
