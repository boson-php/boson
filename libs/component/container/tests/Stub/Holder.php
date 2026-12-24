<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

final class Holder
{
    public function __construct(
        public mixed $value = null,
    ) {}

    public function set(mixed $value): void
    {
        $this->value = $value;
    }
}
