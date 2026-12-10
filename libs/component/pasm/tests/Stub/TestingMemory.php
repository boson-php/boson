<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests\Stub;

use Boson\Component\Pasm\Driver\Memory\ExecutableMemoryInterface;
use Boson\Component\Pasm\Exception\InternalErrorException;
use FFI\CData;
use FFI\ParserException;

/**
 * Memory backed by the PHP-owned buffers, which records the calls
 * and fails the requested operations.
 */
final class TestingMemory implements ExecutableMemoryInterface
{
    /**
     * @var list<non-empty-string>
     */
    public private(set) array $calls = [];

    /**
     * Code found in the memory at the moment of protection.
     *
     * @var list<string>
     */
    public private(set) array $protectedCode = [];

    /**
     * @var list<CData>
     */
    public private(set) array $allocated = [];

    /**
     * @var list<CData>
     */
    public private(set) array $released = [];

    /**
     * Weak, so the function is released once the test drops it.
     *
     * @var \WeakReference<CData>|null
     */
    public private(set) ?\WeakReference $lastFunction = null;

    /**
     * @var list<CData>
     */
    private array $buffers = [];

    public function __construct(
        private readonly bool $failAllocation = false,
        private readonly bool $failProtection = false,
        private readonly bool $failCast = false,
        private readonly bool $failRelease = false,
    ) {}

    public function allocate(int $length): CData
    {
        $this->calls[] = \sprintf('allocate(%d)', $length);

        if ($this->failAllocation) {
            throw InternalErrorException::becauseInternalErrorOccurs('allocation failed');
        }

        // The buffer is kept alive here, the pointer
        // to it is returned like the native memory
        $buffer = \FFI::cdef()->new(\sprintf('uint8_t[%d]', \max(1, $length)));
        $this->buffers[] = $buffer;

        return $this->allocated[] = \FFI::addr($buffer[0]);
    }

    public function protect(CData $memory, int $length): void
    {
        $this->calls[] = \sprintf('protect(%d)', $length);
        $this->protectedCode[] = \FFI::string($memory, $length);

        if ($this->failProtection) {
            throw InternalErrorException::becauseInternalErrorOccurs('protection failed');
        }
    }

    public function release(CData $memory, int $length): void
    {
        $this->calls[] = \sprintf('release(%d)', $length);
        $this->released[] = $memory;

        if ($this->failRelease) {
            throw InternalErrorException::becauseInternalErrorOccurs('release failed');
        }
    }

    public function cast(string $signature, CData $memory): CData
    {
        $this->calls[] = \sprintf('cast(%s)', $signature);

        if ($this->failCast) {
            throw new ParserException('cast failed');
        }

        // A callable pointer to the buffer, which must never be called
        $function = \FFI::cdef()->cast($signature, $memory);

        $this->lastFunction = \WeakReference::create($function);

        return $function;
    }
}
