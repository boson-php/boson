<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests\Stub;

use Boson\Component\Pasm\Driver\Memory\ExecutableMemoryInterface;
use Boson\Component\Pasm\Exception\InternalErrorException;
use FFI\CData;
use FFI\ParserException;

final class TestingMemory implements ExecutableMemoryInterface
{
    /**
     * @var list<non-empty-string>
     */
    public private(set) array $calls = [];

    /**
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

        // The returned pointer does not own the buffer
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

        $function = \FFI::cdef()->cast($signature, $memory);

        $this->lastFunction = \WeakReference::create($function);

        return $function;
    }
}
