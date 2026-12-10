<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Loader;

use Boson\Component\Saucer\Exception\Environment\UnsupportedArchitectureException;
use Boson\Component\Saucer\Exception\Environment\UnsupportedOperatingSystemException;

/**
 * Bundled builds of the library, the value is the file name.
 */
enum Library: string
{
    case WindowsX64 = 'libboson-windows-x86_64.dll';
    case LinuxGtkX64 = 'libboson-linux-gtk-x86_64.so';
    case LinuxQtX64 = 'libboson-linux-qt-x86_64.so';
    case DarwinUniversal = 'libboson-darwin-universal.dylib';

    /**
     * Lower-cased `XDG_CURRENT_DESKTOP` entries of the Qt-based desktops.
     *
     * @var list<non-empty-string>
     */
    private const array QT_DESKTOPS = ['kde', 'lxqt'];

    /**
     * Lower-cased `php_uname('m')` values of the x86_64 machines.
     *
     * @var list<non-empty-string>
     */
    private const array X64_MACHINES = ['amd64', 'x64', 'x86_64'];

    /**
     * Lower-cased `php_uname('m')` values of the AArch64 machines.
     *
     * @var list<non-empty-string>
     */
    private const array ARM64_MACHINES = ['arm64', 'aarch64'];

    /**
     * Selects the build for the running PHP process.
     *
     * @throws UnsupportedOperatingSystemException in case of there is no
     *         build for the current operating system
     * @throws UnsupportedArchitectureException in case of there is no
     *         build for the current CPU architecture
     */
    public static function createFromGlobals(): self
    {
        return self::createFromPlatform(
            os: \PHP_OS_FAMILY,
            machine: \php_uname('m'),
            intSize: \PHP_INT_SIZE,
            desktop: self::getCurrentDesktop(),
        );
    }

    /**
     * @param string $os Operating system family in {@see \PHP_OS_FAMILY} format
     * @param string $machine Machine type in `php_uname('m')` format
     * @param int $intSize Size of the PHP integer in bytes ({@see \PHP_INT_SIZE}).
     *        The machine type describes the OS kernel, so the bitness of the
     *        PHP build is taken from here: a 32-bit PHP cannot load a 64-bit
     *        library even on a 64-bit OS.
     * @param string $desktop Colon-separated list of desktop names in
     *        `XDG_CURRENT_DESKTOP` format, like "KDE:Plasma"
     *
     * @throws UnsupportedOperatingSystemException in case of there is no
     *         build for the operating system
     * @throws UnsupportedArchitectureException in case of there is no
     *         build for the CPU architecture
     */
    public static function createFromPlatform(string $os, string $machine, int $intSize, string $desktop): self
    {
        return match ($os) {
            'Windows' => self::createForWindows($machine, $intSize),
            'Linux' => self::createForLinux($machine, $intSize, $desktop),
            'Darwin' => self::createForDarwin($machine, $intSize),
            default => throw UnsupportedOperatingSystemException::becauseOperatingSystemIsInvalid($os),
        };
    }

    /**
     * @throws UnsupportedArchitectureException in case of not x86_64 machine
     */
    private static function createForWindows(string $machine, int $intSize): self
    {
        if (self::isX64($machine, $intSize)) {
            return self::WindowsX64;
        }

        throw self::unsupportedArchitecture($machine, $intSize);
    }

    /**
     * @throws UnsupportedArchitectureException in case of not x86_64 machine
     */
    private static function createForLinux(string $machine, int $intSize, string $desktop): self
    {
        if (!self::isX64($machine, $intSize)) {
            throw self::unsupportedArchitecture($machine, $intSize);
        }

        if (self::isQtDesktop($desktop)) {
            return self::LinuxQtX64;
        }

        return self::LinuxGtkX64;
    }

    /**
     * @throws UnsupportedArchitectureException in case of neither x86_64
     *         nor AArch64 machine
     */
    private static function createForDarwin(string $machine, int $intSize): self
    {
        if (self::isX64($machine, $intSize) || self::isArm64($machine, $intSize)) {
            return self::DarwinUniversal;
        }

        throw self::unsupportedArchitecture($machine, $intSize);
    }

    private static function isX64(string $machine, int $intSize): bool
    {
        return $intSize >= 8
            && \in_array(\strtolower($machine), self::X64_MACHINES, true);
    }

    private static function isArm64(string $machine, int $intSize): bool
    {
        return $intSize >= 8
            && \in_array(\strtolower($machine), self::ARM64_MACHINES, true);
    }

    private static function isQtDesktop(string $desktop): bool
    {
        $desktops = \explode(':', \strtolower($desktop));

        return \array_intersect($desktops, self::QT_DESKTOPS) !== [];
    }

    private static function getCurrentDesktop(): string
    {
        $desktop = $_SERVER['XDG_CURRENT_DESKTOP'] ?? '';

        if (\is_string($desktop)) {
            return $desktop;
        }

        return '';
    }

    private static function unsupportedArchitecture(string $machine, int $intSize): UnsupportedArchitectureException
    {
        if ($intSize < 8) {
            $machine .= ' (32-bit PHP)';
        }

        return UnsupportedArchitectureException::becauseArchitectureIsInvalid($machine);
    }
}
