<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\WindowsRegistry;

use FFI\CData;
use FFI\CType;
use FFI\Env\Exception\EnvironmentException;
use FFI\Env\Runtime;
use FFI\Exception as FFIException;
use FFI\ParserException;

/**
 * @phpstan-type Advapi32Functions object{
 *     RegGetValueA: callable(CData, string, string, int<0, 4294967295>, CData|null, CData|null, CData|null): int<-2147483648, 2147483647>
 * }
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo\Factory\Driver
 */
final readonly class Advapi32
{
    private \FFI $ffi;

    /**
     * @var Advapi32Functions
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
            lib: 'advapi32.dll',
        );

        // FFI exposes each C function as a callable property, while
        // the set of these properties is unknown to static analysis
        /** @var Advapi32Functions $functions */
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
     * Retrieves the type and data for the specified registry value.
     *
     * @link https://learn.microsoft.com/en-us/windows/win32/api/winreg/nf-winreg-reggetvaluea
     *
     * @param int<0, 4294967295> $dwFlags
     * @param CData|null $pdwType Pointer to the `DWORD`, which receives
     *        the type of the value
     * @param CData|null $pcbData Pointer to the `DWORD` with the size of
     *        the buffer, which receives the size of the data
     *
     * @return int<-2147483648, 2147483647> Zero on success or the error code
     */
    public function RegGetValueA(
        CData $hKey,
        string $lpSubKey,
        string $lpValue,
        int $dwFlags,
        ?CData $pdwType,
        ?CData $pvData,
        ?CData $pcbData,
    ): int {
        return ($this->functions->RegGetValueA)($hKey, $lpSubKey, $lpValue, $dwFlags, $pdwType, $pvData, $pcbData);
    }
}

__halt_compiler();

typedef char CHAR;
typedef long LONG;
typedef unsigned long DWORD;
typedef void *PVOID;
typedef const CHAR *LPCSTR;
typedef PVOID HANDLE;
typedef HANDLE HKEY;
typedef LONG LSTATUS;
typedef DWORD *LPDWORD;

LSTATUS RegGetValueA(
    HKEY    hKey,
    LPCSTR  lpSubKey,
    LPCSTR  lpValue,
    DWORD   dwFlags,
    LPDWORD pdwType,
    PVOID   pvData,
    LPDWORD pcbData
);
