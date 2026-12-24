<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

final readonly class Title
{
    public function __construct(
        public ServiceInterface $service,
        public Window $window,
    ) {}
}
