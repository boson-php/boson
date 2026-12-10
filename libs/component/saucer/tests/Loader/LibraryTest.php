<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests\Loader;

use Boson\Component\Saucer\Exception\Environment\UnsupportedArchitectureException;
use Boson\Component\Saucer\Exception\Environment\UnsupportedOperatingSystemException;
use Boson\Component\Saucer\Loader\Library;
use Boson\Component\Saucer\Loader\LibraryDetector;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class LibraryTest
{
    #[DataSet(['Windows', 'AMD64', '', Library::WindowsX64], 'windows amd64')]
    #[DataSet(['Windows', 'x64', '', Library::WindowsX64], 'windows x64')]
    #[DataSet(['Linux', 'x86_64', '', Library::LinuxGtkX64], 'linux without desktop')]
    #[DataSet(['Linux', 'x86_64', 'GNOME', Library::LinuxGtkX64], 'linux gnome')]
    #[DataSet(['Linux', 'x86_64', 'ubuntu:GNOME', Library::LinuxGtkX64], 'linux gnome in list')]
    #[DataSet(['Linux', 'x86_64', 'KDE', Library::LinuxQtX64], 'linux kde')]
    #[DataSet(['Linux', 'x86_64', 'kde', Library::LinuxQtX64], 'linux kde in lower case')]
    #[DataSet(['Linux', 'x86_64', 'KDE:Plasma', Library::LinuxQtX64], 'linux kde in list')]
    #[DataSet(['Linux', 'x86_64', 'X-Custom:KDE', Library::LinuxQtX64], 'linux kde at the end of list')]
    #[DataSet(['Linux', 'x86_64', 'LXQt', Library::LinuxQtX64], 'linux lxqt')]
    #[DataSet(['Darwin', 'x86_64', '', Library::DarwinUniversal], 'macos intel')]
    #[DataSet(['Darwin', 'arm64', '', Library::DarwinUniversal], 'macos apple silicon')]
    #[DataSet(['Windows', 'AMD64', 'KDE', Library::WindowsX64], 'desktop is ignored outside linux')]
    public function testCreateFromPlatform(string $os, string $machine, string $desktop, Library $expected): void
    {
        $library = Library::createFromPlatform(os: $os, machine: $machine, intSize: 8, desktop: $desktop);

        Assert::same($library, $expected);
    }

    #[DataSet(['Windows', 'aarch64', 8], 'windows arm64')]
    #[DataSet(['Windows', 'i686', 8], 'windows x86')]
    #[DataSet(['Windows', 'AMD64', 4], '32-bit php on windows amd64')]
    #[DataSet(['Linux', 'aarch64', 8], 'linux arm64')]
    #[DataSet(['Linux', 'armv7l', 8], 'linux arm')]
    #[DataSet(['Linux', 'x86_64', 4], '32-bit php on linux x86_64')]
    #[DataSet(['Linux', 'arm64ilp32', 8], 'linux arm64 ilp32')]
    #[DataSet(['Darwin', 'i386', 8], 'macos x86')]
    #[DataSet(['Darwin', 'arm64', 4], '32-bit php on macos arm64')]
    #[DataSet(['Darwin', 'riscv64', 8], 'macos unknown')]
    public function testUnsupportedArchitectureIsRejected(string $os, string $machine, int $intSize): never
    {
        Expect::exception(UnsupportedArchitectureException::class)
            ->withMessageContaining($machine);

        Library::createFromPlatform(os: $os, machine: $machine, intSize: $intSize, desktop: '');
    }

    public function testRejectedArchitectureMentionsBitnessOfPhp(): never
    {
        Expect::exception(UnsupportedArchitectureException::class)
            ->withMessageContaining('32-bit');

        Library::createFromPlatform(os: 'Windows', machine: 'AMD64', intSize: 4, desktop: '');
    }

    #[DataSet(['BSD'], 'bsd')]
    #[DataSet(['Solaris'], 'solaris')]
    #[DataSet(['Unknown'], 'unknown')]
    public function testUnsupportedOperatingSystemIsRejected(string $os): never
    {
        Expect::exception(UnsupportedOperatingSystemException::class)
            ->withMessageContaining($os);

        Library::createFromPlatform(os: $os, machine: 'x86_64', intSize: 8, desktop: '');
    }

    #[DataSet([Library::WindowsX64], 'windows')]
    #[DataSet([Library::LinuxGtkX64], 'linux gtk')]
    #[DataSet([Library::LinuxQtX64], 'linux qt')]
    #[DataSet([Library::DarwinUniversal], 'macos')]
    public function testLibraryIsBundled(Library $library): void
    {
        Assert::true(\is_file(LibraryDetector::DEFAULT_BIN_DIR . '/' . $library->value));
    }
}
