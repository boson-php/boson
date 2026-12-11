<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver;

use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\Factory\Driver\WindowsRegistry\Advapi32;
use FFI\Env\Runtime;
use FFI\Exception as FFIException;

/**
 * Reads the CPU vendor and name from the Windows registry.
 */
final readonly class WindowsRegistryDriver implements
    VendorDriverInterface,
    NameDriverInterface
{
    /**
     * Restricts the type of the value to the REG_SZ.
     */
    private const int RRF_RT_REG_SZ = 0x00000002;

    /**
     * The registry root of the HKLM, the sign-extended value of the
     *
     * ```
     *  ((HKEY)(LONG_PTR)(LONG)0x80000002)
     * ```
     */
    private const int HKEY_LOCAL_MACHINE = 0xFFFFFFFF << 32 | 0x80000002;

    /**
     * @var non-empty-string
     */
    private const string REG_PATH_CPU_INFO = 'HARDWARE\DESCRIPTION\System\CentralProcessor\0';

    /**
     * The maximum size of the value, including the terminating zero.
     */
    private const int BUFFER_SIZE = 255;

    private Advapi32 $advapi32;

    public function __construct()
    {
        $this->advapi32 = new \ReflectionClass(Advapi32::class)
            ->newLazyProxy(static fn(): Advapi32 => new Advapi32());
    }

    public function tryGetVendor(ArchitectureInterface $arch): ?string
    {
        return $this->tryGetString('VendorIdentifier');
    }

    public function tryGetName(ArchitectureInterface $arch): ?string
    {
        return $this->tryGetString('ProcessorNameString');
    }

    /**
     * @param non-empty-string $name
     *
     * @return non-empty-string|null
     */
    private function tryGetString(string $name): ?string
    {
        if (\PHP_OS_FAMILY !== 'Windows' || !Runtime::isAvailable()) {
            return null;
        }

        try {
            $result = $this->readString($name);
        } catch (FFIException) {
            // The library is loaded lazily, on the first call
            return null;
        }

        if ($result === '') {
            return null;
        }

        return $result;
    }

    /**
     * Returns an empty string if the value cannot be read.
     *
     * @param non-empty-string $name
     *
     * @throws FFIException in case of the library cannot be loaded
     */
    private function readString(string $name): string
    {
        $buffer = $this->advapi32->new(\sprintf('char[%d]', self::BUFFER_SIZE));
        $size = $this->advapi32->new('DWORD');
        $size->cdata = self::BUFFER_SIZE;

        $status = $this->advapi32->RegGetValueA(
            hKey: $this->advapi32->cast('HKEY', self::HKEY_LOCAL_MACHINE),
            lpSubKey: self::REG_PATH_CPU_INFO,
            lpValue: $name,
            dwFlags: self::RRF_RT_REG_SZ,
            pdwType: null,
            pvData: \FFI::addr($buffer),
            pcbData: \FFI::addr($size),
        );

        if ($status !== 0) {
            return '';
        }

        // The size includes the terminating zero, and some
        // Intel CPUs pad the name with the leading spaces
        return \trim(\FFI::string($buffer, self::toLength($size->cdata)), "\0 ");
    }

    /**
     * The size is written by the system function, so it is unknown
     * to the static analysis.
     *
     * @return int<0, max>
     */
    private static function toLength(mixed $value): int
    {
        if (!\is_int($value) || $value < 0) {
            return 0;
        }

        return $value;
    }
}
