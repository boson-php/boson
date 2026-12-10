<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver\Memory;

use Boson\Component\Pasm\Exception\InternalErrorException;
use FFI\CData;
use FFI\ParserException;

/**
 * Platform-specific management of the memory for the executable code.
 *
 * The memory is allocated writable and then made executable, so the code
 * is never writable and executable at the same time.
 *
 * @internal this is an internal library interface, please do not use it in your code
 * @psalm-internal Boson\Component\Pasm
 */
interface ExecutableMemoryInterface
{
    /**
     * Allocates the writable memory.
     *
     * @param int<0, max> $length number of bytes to allocate
     *
     * @throws InternalErrorException in case of allocation fails
     */
    public function allocate(int $length): CData;

    /**
     * Makes the memory executable and no more writable.
     *
     * @param int<0, max> $length number of bytes in the region
     *
     * @throws InternalErrorException in case of protection fails
     */
    public function protect(CData $memory, int $length): void;

    /**
     * Releases the memory previously allocated by {@see allocate()}.
     *
     * @param int<0, max> $length number of bytes in the region
     *
     * @throws InternalErrorException in case of release fails
     */
    public function release(CData $memory, int $length): void;

    /**
     * Casts the memory to the function pointer of the given signature.
     *
     * @param non-empty-string $signature
     *
     * @throws ParserException in case of the signature is not a valid
     *         C function pointer type
     */
    public function cast(string $signature, CData $memory): CData;
}
