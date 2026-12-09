<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Tests\WeakClosureTest;

final class ChildStub extends ParentStub
{
    public function name(): string
    {
        return 'child';
    }

    public function getParentName(): \Closure
    {
        return parent::name(...);
    }
}
