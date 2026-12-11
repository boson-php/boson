<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\Sysctl;

use FFI\CData;
use FFI\CType;
use FFI\Env\Exception\EnvironmentException;
use FFI\Env\Runtime;
use FFI\Exception as FFIException;
use FFI\ParserException;

/**
 * Bindings of the libc system information functions of macOS and BSD.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo\Factory\Driver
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
     *         (like on Linux and OpenBSD)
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
    public function new(CType|string $type): CData
    {
        return $this->ffi->new($type);
    }

    /**
     * Retrieves the system information by its name.
     *
     * @link https://man.freebsd.org/cgi/man.cgi?query=sysctlbyname
     *
     * @param non-empty-string $name
     * @param CData|null $oldp The buffer, which receives the value, or
     *        {@see null} to receive only the size of the value
     * @param CData $oldlenp Pointer to the `size_t` with the size of the
     *        buffer, which receives the size of the value
     *
     * @return bool {@see true} on success
     */
    public function sysctlbyname(string $name, ?CData $oldp, CData $oldlenp): bool
    {
        return $this->ffi->sysctlbyname($name, $oldp, $oldlenp, null, 0) === 0;
    }
}

__halt_compiler();

int sysctlbyname(const char *name, void *oldp, size_t *oldlenp, void *newp, size_t newlen);
