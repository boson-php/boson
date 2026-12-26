<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver\Memory;

use Boson\Component\Pasm\Exception\InternalErrorException;
use FFI\CData;

/**
 * The owner of the allocated memory, which is released along with it.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Pasm
 */
final class MemoryBlock
{
    public private(set) bool $isReleased = false;

    public function __construct(
        private readonly ExecutableMemoryInterface $memory,
        public readonly CData $address,
        /**
         * @var int<0, max>
         */
        private readonly int $length,
    ) {}

    public function __destruct()
    {
        $this->isReleased = true;

        try {
            $this->memory->release($this->address, $this->length);
        } catch (InternalErrorException $e) {
            // An exception of the destructor would be thrown
            // at an arbitrary point of the program
            \trigger_error($e->getMessage() . ', the memory of the compiled code is leaked', \E_USER_WARNING);
        }
    }
}
