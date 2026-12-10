<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver\Nix;

use FFI\CData;
use FFI\CType;
use FFI\Env\Exception\EnvironmentException;
use FFI\Env\Runtime;
use FFI\Exception as FFIException;
use FFI\ParserException;

/**
 * Bindings of the libc memory management functions.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Pasm\Driver
 */
final readonly class Libc
{
    private \FFI $ffi;

    /**
     * The functions are looked up among the symbols already loaded into
     * the process, PHP is linked against the libc.
     *
     * @throws EnvironmentException in case of the FFI extension
     *         is not available
     * @throws FFIException in case of the functions cannot be found
     */
    public function __construct()
    {
        Runtime::assertAvailable();

        $this->ffi = \FFI::cdef(
            code: (string) \file_get_contents(__FILE__, offset: __COMPILER_HALT_OFFSET__),
        );
    }

    /**
     * @param CType|non-empty-string $type
     *
     * @throws ParserException in case of the type declaration is invalid
     */
    public function cast(CType|string $type, CData|int|float|bool|null $ptr): CData
    {
        return $this->ffi->cast($type, $ptr);
    }

    /**
     * Creates a new mapping in the virtual address space of the calling
     * process. The starting address for the new mapping is specified in addr.
     * The length argument specifies the length of the mapping (which must be
     * greater than 0).
     *
     * @link https://man7.org/linux/man-pages/man2/mmap.2.html
     *
     * @param int<0, max> $length
     * @param int<-2147483648, 2147483647> $prot
     * @param int<-2147483648, 2147483647> $flags
     * @param int<-2147483648, 2147483647> $fd
     *
     * @return CData|null The mapped memory, or `MAP_FAILED` (that is,
     *         `(void *) -1`) on error
     */
    public function mmap(?CData $addr, int $length, int $prot, int $flags, int $fd, int $offset): ?CData
    {
        return $this->ffi->mmap($addr, $length, $prot, $flags, $fd, $offset);
    }

    /**
     * Changes the access protections for the calling process's memory pages
     * containing any part of the address range in the interval
     * `[addr, addr+size-1]`. The `addr` must be aligned to a page boundary.
     *
     * @link https://man7.org/linux/man-pages/man2/mprotect.2.html
     *
     * @param int<0, max> $length
     * @param int<-2147483648, 2147483647> $prot
     *
     * @return int<-2147483648, 2147483647> `0` on success, `-1` on error
     */
    public function mprotect(CData $addr, int $length, int $prot): int
    {
        return $this->ffi->mprotect($addr, $length, $prot);
    }

    /**
     * Removes any mappings for those entire pages containing any part of
     * the address space of the process starting at addr and continuing
     * for length bytes.
     *
     * @link https://man7.org/linux/man-pages/man3/munmap.3p.html
     *
     * @param int<0, max> $length
     *
     * @return int<-2147483648, 2147483647> `0` on success, `-1` on error
     */
    public function munmap(CData $addr, int $length): int
    {
        return $this->ffi->munmap($addr, $length);
    }
}

__halt_compiler();

void* mmap(void* addr, size_t length, int prot, int flags, int fd, off_t offset);

int mprotect(void* addr, size_t len, int prot);

int munmap(void* addr, size_t length);
