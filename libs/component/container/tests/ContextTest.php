<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests;

use Boson\Component\Container\Context;
use Boson\Component\Container\Exception\InvalidContextException;
use Testo\Codecov\Covers;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(Context::class)]
final class ContextTest
{
    public function testNameOfNestedContextIsNotUnique(): never
    {
        Expect::exception(InvalidContextException::class)
            ->withMessageContaining('"app"');

        new Context('app', contexts: [
            new Context('window', contexts: [new Context('app')]),
        ]);
    }

    public function testNamesOfSiblingsAreNotUnique(): never
    {
        Expect::exception(InvalidContextException::class)
            ->withMessageContaining('"window"');

        new Context('app', contexts: [new Context('window'), new Context('window')]);
    }
}
