<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Tests\WeakClosureTest;

final class MagicStub
{
    /**
     * @param list<mixed> $args
     */
    public function __call(string $name, array $args): string
    {
        return \sprintf('%s(%s)', $name, \implode(', ', $args));
    }

    /**
     * Inaccessible from the outside, so the outside call goes to the
     * {@see __call()} magic method.
     */
    private function hidden(): string
    {
        return 'hidden';
    }
}
