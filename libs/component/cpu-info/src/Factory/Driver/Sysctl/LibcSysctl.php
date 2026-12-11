<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\Sysctl;

use FFI\Env\Runtime;
use FFI\Exception as FFIException;

/**
 * Reads the system information using the libc "sysctlbyname()",
 * the other systems (like Linux and Windows) read nothing.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo
 */
final class LibcSysctl implements SysctlInterface
{
    private Libc $libc {
        get => $this->libc ??= new Libc();
    }

    public function read(string $key): ?string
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
