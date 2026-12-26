<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver;

use Boson\Component\Pasm\Driver\Memory\CompiledFunction;
use Boson\Component\Pasm\Driver\Memory\ExecutableMemoryInterface;
use Boson\Component\Pasm\Driver\Memory\MemoryBlock;
use FFI\CData;
use FFI\CType;
use FFI\ParserException;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Pasm
 */
abstract class MemoryDriver implements DriverInterface
{
    public function __construct(
        private readonly ExecutableMemoryInterface $memory,
    ) {}

    public function compile(string $signature, string $code): callable
    {
        $length = \strlen($code);

        $block = new MemoryBlock($this->memory, $this->memory->allocate($length), $length);

        \FFI::memcpy($block->address, $code, $length);

        $this->memory->protect($block->address, $length);

        $function = \FFI::cdef()->cast($signature, $block->address);

        self::assertFunctionPointer($function, $signature);

        // PHP releases a temporary CData before calling it,
        // so the function must not be returned as is
        return new CompiledFunction($function, $block);
    }

    /**
     * @throws ParserException
     */
    private static function assertFunctionPointer(CData $function, string $signature): void
    {
        $type = \FFI::typeof($function);

        if ($type->getKind() === CType::TYPE_POINTER
            && $type->getPointerType()->getKind() === CType::TYPE_FUNC) {
            return;
        }

        throw new ParserException(\sprintf('The "%s" is not a function pointer type', $signature));
    }
}
