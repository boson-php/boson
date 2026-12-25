<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

final class Service implements ServiceInterface
{
    public string $name = 'service';
}
