<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver;

use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\Factory\Driver\Sysctl\Libc;
use FFI\Env\Runtime;
use FFI\Exception as FFIException;

/**
 * Reads the CPU information of macOS and BSD using the sysctl,
 * the first existing key of each list is used.
 */
final class SysctlDriver implements
    NameDriverInterface,
    VendorDriverInterface,
    CoresDriverInterface,
    ThreadsDriverInterface
{
    /**
     * The "hw.model" of macOS is the model of the Mac (like "MacBookPro18,3"),
     * so the "machdep.cpu.brand_string" goes first.
     *
     * @var list<non-empty-string>
     */
    private const array NAME_KEYS = ['machdep.cpu.brand_string', 'hw.model'];

    /**
     * Exists on the Intel Macs only.
     *
     * @var list<non-empty-string>
     */
    private const array VENDOR_KEYS = ['machdep.cpu.vendor'];

    /**
     * macOS and FreeBSD.
     *
     * @var list<non-empty-string>
     */
    private const array CORES_KEYS = ['hw.physicalcpu', 'kern.smp.cores'];

    /**
     * macOS and BSD.
     *
     * @var list<non-empty-string>
     */
    private const array THREADS_KEYS = ['hw.logicalcpu', 'hw.ncpu'];

    private Libc $libc {
        get => $this->libc ??= new Libc();
    }

    public function tryGetName(ArchitectureInterface $arch): ?string
    {
        return $this->tryGetString(self::NAME_KEYS);
    }

    public function tryGetVendor(ArchitectureInterface $arch): ?string
    {
        return $this->tryGetString(self::VENDOR_KEYS);
    }

    public function tryGetCores(ArchitectureInterface $arch): ?int
    {
        return $this->tryGetCount(self::CORES_KEYS);
    }

    public function tryGetThreads(ArchitectureInterface $arch): ?int
    {
        return $this->tryGetCount(self::THREADS_KEYS);
    }

    /**
     * @param list<non-empty-string> $keys
     *
     * @return non-empty-string|null
     */
    private function tryGetString(array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = \trim($this->read($key) ?? '', "\0 ");

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param list<non-empty-string> $keys
     *
     * @return int<1, max>|null
     */
    private function tryGetCount(array $keys): ?int
    {
        foreach ($keys as $key) {
            $value = $this->read($key) ?? '';

            // The integers are the native "int" or "int64_t"
            $count = match (\strlen($value)) {
                4 => \unpack('l', $value)[1] ?? null,
                8 => \unpack('q', $value)[1] ?? null,
                default => null,
            };

            if (\is_int($count) && $count > 0) {
                return $count;
            }
        }

        return null;
    }

    /**
     * Returns the raw bytes of the value, or {@see null} if the key
     * does not exist or the sysctl is not available.
     *
     * @param non-empty-string $key
     */
    private function read(string $key): ?string
    {
        if (!\in_array(\PHP_OS_FAMILY, ['Darwin', 'BSD'], true) || !Runtime::isAvailable()) {
            return null;
        }

        try {
            $size = $this->libc->new('size_t');

            // The first call returns the size of the value
            if (!$this->libc->sysctlbyname($key, null, \FFI::addr($size))) {
                return null;
            }

            $length = self::toSize($size->cdata);

            if ($length === 0) {
                return null;
            }

            $buffer = $this->libc->new(\sprintf('uint8_t[%d]', $length));

            if (!$this->libc->sysctlbyname($key, $buffer, \FFI::addr($size))) {
                return null;
            }

            return \FFI::string($buffer, \min($length, self::toSize($size->cdata)));
        } catch (FFIException) {
            // The library function is missing (like on OpenBSD)
            return null;
        }
    }

    /**
     * The size is written by the system function, so it is unknown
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
