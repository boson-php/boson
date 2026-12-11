<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver\WindowsRegistry;

use FFI\CData;
use FFI\Env\Runtime;
use FFI\Exception as FFIException;

/**
 * Reads the values of the HKLM registry key using the advapi32 library,
 * the unavailable library (like on any OS except Windows) reads nothing.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\OsInfo
 */
final class Advapi32Registry implements RegistryInterface
{
    /**
     * Restricts the type of the value to the REG_SZ.
     */
    private const int RRF_RT_REG_SZ = 0x00000002;

    /**
     * Restricts the type of the value to the REG_DWORD.
     */
    private const int RRF_RT_REG_DWORD = 0x00000010;

    /**
     * The registry root of the HKLM, the sign-extended value of the
     *
     * ```
     *  ((HKEY)(LONG_PTR)(LONG)0x80000002)
     * ```
     *
     * The negative LONG is sign-extended to the pointer of both 32-bit
     * and 64-bit PHP, while the "0x80000002" is a float on 32-bit PHP.
     */
    private const int HKEY_LOCAL_MACHINE = -0x7FFFFFFE;

    /**
     * The maximum size of the string value, including the terminating zero.
     */
    private const int BUFFER_SIZE = 255;

    /**
     * The library is loaded on the first read.
     */
    private Advapi32 $advapi32 {
        get => $this->advapi32 ??= new Advapi32();
    }

    public function __construct(
        /**
         * The path of the key, like "SOFTWARE\Microsoft\Windows NT\CurrentVersion"
         *
         * @var non-empty-string
         */
        private readonly string $key,
    ) {}

    public function readString(string $name): string
    {
        if (!Runtime::isAvailable()) {
            return '';
        }

        try {
            $buffer = $this->advapi32->new(\sprintf('char[%d]', self::BUFFER_SIZE));
            $size = $this->read($name, self::RRF_RT_REG_SZ, $buffer);
        } catch (FFIException) {
            // The library is loaded lazily, on the first call
            return '';
        }

        // The size includes the terminating zero
        return \rtrim(\FFI::string($buffer, $size), "\0");
    }

    public function readDword(string $name): int
    {
        if (!Runtime::isAvailable()) {
            return 0;
        }

        try {
            $buffer = $this->advapi32->new('DWORD');

            if ($this->read($name, self::RRF_RT_REG_DWORD, $buffer) === 0) {
                return 0;
            }
        } catch (FFIException) {
            return 0;
        }

        return self::toSize($buffer->cdata);
    }

    /**
     * Returns the size of the value, or zero if it cannot be read.
     *
     * @param non-empty-string $name
     * @param int<0, 4294967295> $type
     *
     * @return int<0, max>
     * @throws FFIException in case of the library cannot be loaded
     */
    private function read(string $name, int $type, CData $buffer): int
    {
        $size = $this->advapi32->new('DWORD');
        $size->cdata = \FFI::sizeof($buffer);

        $status = $this->advapi32->RegGetValueA(
            hKey: $this->advapi32->cast('HKEY', self::HKEY_LOCAL_MACHINE),
            lpSubKey: $this->key,
            lpValue: $name,
            dwFlags: $type,
            pdwType: null,
            pvData: \FFI::addr($buffer),
            pcbData: \FFI::addr($size),
        );

        if ($status !== 0) {
            return 0;
        }

        return self::toSize($size->cdata);
    }

    /**
     * The value is written by the system function, so it is unknown
     * to the static analysis.
     *
     * @return int<0, max>
     */
    private static function toSize(mixed $value): int
    {
        if (!\is_int($value) || $value < 0) {
            return 0;
        }

        return $value;
    }
}
