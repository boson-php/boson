<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver\Win32;

use FFI\CData;
use FFI\CType;
use FFI\Env\Exception\EnvironmentException;
use FFI\Env\Runtime;
use FFI\Exception as FFIException;
use FFI\ParserException;

/**
 * @phpstan-type Kernel32Functions object{
 *     VirtualAlloc: callable(CData|null, int<0, max>, int<0, 4294967295>, int<0, 4294967295>): (CData|null),
 *     VirtualProtect: callable(CData, int<0, max>, int<0, 4294967295>, CData): int,
 *     VirtualFree: callable(CData, int<0, max>, int<0, 4294967295>): int,
 *     GetLastError: callable(): int<0, 4294967295>
 * }
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Pasm\Driver
 */
final readonly class Kernel32
{
    private \FFI $ffi;

    /**
     * @var Kernel32Functions
     */
    private object $functions;

    /**
     * @throws EnvironmentException in case of the FFI extension
     *         is not available
     * @throws FFIException in case of the library cannot be loaded
     */
    public function __construct()
    {
        Runtime::assertAvailable();

        $this->ffi = \FFI::cdef(
            code: (string) \file_get_contents(__FILE__, offset: __COMPILER_HALT_OFFSET__),
            lib: 'kernel32.dll',
        );

        // FFI exposes each C function as a callable property, while
        // the set of these properties is unknown to static analysis
        /** @var Kernel32Functions $functions */
        $functions = $this->ffi; // @phpstan-ignore varTag.nativeType

        $this->functions = $functions;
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
     * @param CType|non-empty-string $type
     *
     * @throws ParserException in case of the type declaration is invalid
     */
    public function cast(CType|string $type, CData|int|float|bool|null $ptr): CData
    {
        return $this->ffi->cast($type, $ptr);
    }

    /**
     * Reserves, commits, or changes the state of a region
     * of pages in the virtual address space of the calling process.
     *
     * Memory allocated by this function is automatically initialized to zero.
     *
     * @link https://learn.microsoft.com/en-us/windows/win32/api/memoryapi/nf-memoryapi-virtualalloc
     *
     * @param int<0, max> $dwSize
     * @param int<0, 4294967295> $flAllocationType
     * @param int<0, 4294967295> $flProtect
     *
     * @return CData|null The allocated memory, or {@see null} on error
     */
    public function VirtualAlloc(?CData $lpAddress, int $dwSize, int $flAllocationType, int $flProtect): ?CData
    {
        return ($this->functions->VirtualAlloc)($lpAddress, $dwSize, $flAllocationType, $flProtect);
    }

    /**
     * Changes the protection on a region of committed pages
     * in the virtual address space of the calling process.
     *
     * @link https://learn.microsoft.com/en-us/windows/win32/api/memoryapi/nf-memoryapi-virtualprotect
     *
     * @param int<0, max> $dwSize
     * @param int<0, 4294967295> $flNewProtect
     * @param CData $lpflOldProtect Pointer to the `DWORD`, which receives
     *        the previous protection
     */
    public function VirtualProtect(CData $lpAddress, int $dwSize, int $flNewProtect, CData $lpflOldProtect): bool
    {
        return ($this->functions->VirtualProtect)($lpAddress, $dwSize, $flNewProtect, $lpflOldProtect) !== 0;
    }

    /**
     * Releases, decommits, or releases and decommits a region
     * of pages within the virtual address space of the calling process.
     *
     * @link https://learn.microsoft.com/en-us/windows/win32/api/memoryapi/nf-memoryapi-virtualfree
     *
     * @param int<0, max> $dwSize
     * @param int<0, 4294967295> $dwFreeType
     */
    public function VirtualFree(CData $lpAddress, int $dwSize, int $dwFreeType): bool
    {
        return ($this->functions->VirtualFree)($lpAddress, $dwSize, $dwFreeType) !== 0;
    }

    /**
     * Retrieves the calling thread's last-error code value. The last-error
     * code is maintained on a per-thread basis. Multiple threads do not
     * overwrite each other's last-error code.
     *
     * @link https://learn.microsoft.com/en-us/windows/win32/api/errhandlingapi/nf-errhandlingapi-getlasterror
     *
     * @return int<0, 4294967295>
     */
    public function GetLastError(): int
    {
        return ($this->functions->GetLastError)();
    }
}

__halt_compiler();

typedef void *LPVOID;
typedef size_t SIZE_T;
typedef unsigned long DWORD;
typedef DWORD *PDWORD;
typedef int BOOL;

LPVOID VirtualAlloc(
    LPVOID lpAddress,
    SIZE_T dwSize,
    DWORD flAllocationType,
    DWORD flProtect
);

BOOL VirtualProtect(
    LPVOID lpAddress,
    SIZE_T dwSize,
    DWORD flNewProtect,
    PDWORD lpflOldProtect
);

BOOL VirtualFree(
    LPVOID lpAddress,
    SIZE_T dwSize,
    DWORD dwFreeType
);

DWORD GetLastError();
