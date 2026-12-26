<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests\Driver\Memory;

use Boson\Component\Pasm\Driver\Memory\CompiledFunction;
use Boson\Component\Pasm\Driver\Memory\MemoryBlock;
use Boson\Component\Pasm\Exception\FunctionReleasedException;
use Boson\Component\Pasm\Tests\Stub\TestingMemory;
use Testo\Expect;
use Testo\Test;

#[Test]
final class CompiledFunctionTest
{
    /**
     * Regression: at the end of the process the memory may be released
     * before its function, so the call crashed the process.
     */
    public function testReleasedFunctionIsNotCalled(): never
    {
        $memory = new TestingMemory();
        $block = new MemoryBlock($memory, $memory->allocate(1), 1);
        $function = new CompiledFunction(\FFI::cdef()->cast('void(*)()', $block->address), $block);

        // The same as PHP does for the referenced objects
        $block->__destruct();

        Expect::exception(FunctionReleasedException::class);

        $function();
    }
}
