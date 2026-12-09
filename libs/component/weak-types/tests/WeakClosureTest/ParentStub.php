<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Tests\WeakClosureTest;

abstract class ParentStub
{
    private string $secret = 'parent private';

    private function secret(): string
    {
        return $this->secret;
    }

    public function getMethod(): \Closure
    {
        return $this->secret(...);
    }

    public function getAnonymous(): \Closure
    {
        return function (): string {
            return $this->secret;
        };
    }

    public function name(): string
    {
        return 'parent';
    }
}
