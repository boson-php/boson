<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\CpuId;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\ArchitectureInterface;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo\Factory\Driver
 */
final readonly class NativeAmd64
{
    /**
     * Checks whether the x86-64 code can be executed by the process.
     *
     * Note: The result is {@see false} on any other machine even if the
     *       given architecture is x86-64 (like the overridden one), since
     *       the x86-64 code kills the process on another CPU.
     */
    public static function isSupported(ArchitectureInterface $arch): bool
    {
        return $arch->is(Architecture::Amd64)
            && self::isNativeAmd64();
    }

    /**
     * The 32-bit PHP cannot execute the 64-bit code even on the x86-64 CPU.
     */
    private static function isNativeAmd64(): bool
    {
        $machine = \php_uname('m');

        if (\PHP_INT_SIZE !== 8 || $machine === '') {
            return false;
        }

        return Architecture::tryFrom($machine)?->is(Architecture::Amd64) === true;
    }
}
