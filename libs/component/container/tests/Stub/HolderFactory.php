<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

final class HolderFactory
{
    public function create(): Holder
    {
        return new Holder('created');
    }

    public function configure(Holder $holder): void
    {
        $holder->set('configured');
    }
}
