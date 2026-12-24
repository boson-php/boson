<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

final readonly class Page
{
    public function __construct(
        public ServiceInterface $service,
        public Title $title,
        public Window $window,
    ) {}
}
