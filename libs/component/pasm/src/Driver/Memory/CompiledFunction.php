<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver\Memory;

use Boson\Component\Pasm\Exception\FunctionReleasedException;
use FFI\CData;

/**
 * The function, which keeps the memory of its code alive.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Pasm
 */
final readonly class CompiledFunction
{
    public function __construct(
        private CData $function,
        private MemoryBlock $code,
    ) {}

    /**
     * @throws FunctionReleasedException in case of the memory of the code
     *         has already been released
     */
    public function __invoke(mixed ...$arguments): mixed
    {
        // At the end of the process PHP destroys the objects in any order,
        // even the referenced ones, while the call would crash the process
        if ($this->code->isReleased) {
            throw FunctionReleasedException::becauseMemoryIsReleased();
        }

        // @phpstan-ignore callable.nonCallable (a CData of a function pointer is callable)
        return ($this->function)(...$arguments);
    }
}
