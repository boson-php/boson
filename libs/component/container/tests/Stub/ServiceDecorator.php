<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

final readonly class ServiceDecorator implements ServiceInterface
{
    public function __construct(
        public ServiceInterface $inner,
    ) {}
}
