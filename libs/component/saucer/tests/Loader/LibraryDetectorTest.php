<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests\Loader;

use Boson\Component\Saucer\Exception\Environment\UnsupportedArchitectureException;
use Boson\Component\Saucer\Exception\Environment\UnsupportedOperatingSystemException;
use Boson\Component\Saucer\Loader\CpuArchitecture;
use Boson\Component\Saucer\Loader\DesktopEnvironment;
use Boson\Component\Saucer\Loader\LibraryDetector;
use Boson\Component\Saucer\Loader\OperatingSystem;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class LibraryDetectorTest
{
    #[DataSet(
        [OperatingSystem::Windows, CpuArchitecture::Amd64, DesktopEnvironment::Other, 'libboson-windows-x86_64.dll'],
        'windows',
    )]
    #[DataSet(
        [OperatingSystem::Linux, CpuArchitecture::Amd64, DesktopEnvironment::GTK, 'libboson-linux-gtk-x86_64.so'],
        'linux gtk',
    )]
    #[DataSet(
        [OperatingSystem::Linux, CpuArchitecture::Amd64, DesktopEnvironment::QT, 'libboson-linux-qt-x86_64.so'],
        'linux qt',
    )]
    #[DataSet(
        [OperatingSystem::Linux, CpuArchitecture::Amd64, DesktopEnvironment::Other, 'libboson-linux-gtk-x86_64.so'],
        'linux with unknown desktop environment',
    )]
    #[DataSet(
        [OperatingSystem::MacOS, CpuArchitecture::Amd64, DesktopEnvironment::Other, 'libboson-darwin-universal.dylib'],
        'macos intel',
    )]
    #[DataSet(
        [OperatingSystem::MacOS, CpuArchitecture::Arm64, DesktopEnvironment::Other, 'libboson-darwin-universal.dylib'],
        'macos apple silicon',
    )]
    public function testName(
        OperatingSystem $os,
        CpuArchitecture $arch,
        DesktopEnvironment $de,
        string $expected,
    ): void {
        $detector = new LibraryDetector($os, $arch, $de);

        Assert::same($detector->name, $expected);
    }

    #[DataSet([OperatingSystem::Windows, CpuArchitecture::Amd64, DesktopEnvironment::Other], 'windows')]
    #[DataSet([OperatingSystem::Linux, CpuArchitecture::Amd64, DesktopEnvironment::GTK], 'linux gtk')]
    #[DataSet([OperatingSystem::Linux, CpuArchitecture::Amd64, DesktopEnvironment::QT], 'linux qt')]
    #[DataSet([OperatingSystem::MacOS, CpuArchitecture::Arm64, DesktopEnvironment::Other], 'macos')]
    public function testDetectedLibraryIsBundled(
        OperatingSystem $os,
        CpuArchitecture $arch,
        DesktopEnvironment $de,
    ): void {
        $detector = new LibraryDetector($os, $arch, $de);

        Assert::true(\is_file((string) $detector));
    }

    #[DataSet([OperatingSystem::Windows, CpuArchitecture::Arm64], 'windows arm64')]
    #[DataSet([OperatingSystem::Windows, CpuArchitecture::Other], 'windows unknown')]
    #[DataSet([OperatingSystem::Windows, CpuArchitecture::x86], 'windows x86')]
    #[DataSet([OperatingSystem::Linux, CpuArchitecture::x86], 'linux x86')]
    #[DataSet([OperatingSystem::MacOS, CpuArchitecture::x86], 'macos x86')]
    #[DataSet([OperatingSystem::MacOS, CpuArchitecture::Arm], 'macos arm')]
    #[DataSet([OperatingSystem::Linux, CpuArchitecture::Arm64], 'linux arm64')]
    #[DataSet([OperatingSystem::MacOS, CpuArchitecture::Other], 'macos unknown')]
    public function testUnsupportedArchitectureIsRejected(OperatingSystem $os, CpuArchitecture $arch): never
    {
        $detector = new LibraryDetector($os, $arch, DesktopEnvironment::Other);

        Expect::exception(UnsupportedArchitectureException::class);

        echo $detector->name;
    }

    #[DataSet([OperatingSystem::Other], 'unknown')]
    #[DataSet([OperatingSystem::BSD], 'bsd')]
    public function testUnsupportedOperatingSystemIsRejected(OperatingSystem $os): never
    {
        $detector = new LibraryDetector($os, CpuArchitecture::Amd64, DesktopEnvironment::Other);

        Expect::exception(UnsupportedOperatingSystemException::class);

        echo $detector->name;
    }

    public function testUnsupportedArchitectureMessageContainsRejectedArchitecture(): never
    {
        $detector = new LibraryDetector(OperatingSystem::Linux, CpuArchitecture::Arm64, DesktopEnvironment::GTK);

        Expect::exception(UnsupportedArchitectureException::class)
            ->withMessageContaining('Arm64');

        echo $detector->name;
    }

    public function testUnsupportedOperatingSystemMessageContainsRejectedOperatingSystem(): never
    {
        $detector = new LibraryDetector(OperatingSystem::Other, CpuArchitecture::Amd64, DesktopEnvironment::Other);

        Expect::exception(UnsupportedOperatingSystemException::class)
            ->withMessageContaining('Other');

        echo $detector->name;
    }

    public function testDefaultDirectory(): void
    {
        $detector = new LibraryDetector();

        Assert::same($detector->directory, LibraryDetector::DEFAULT_BIN_DIR);
    }

    public function testLocalDirectory(): void
    {
        $detector = new LibraryDetector(OperatingSystem::Windows, CpuArchitecture::Amd64)
            ->withLocalDirectory('/path/to/bin');

        Assert::same($detector->directory, '/path/to/bin');
        Assert::same((string) $detector, '/path/to/bin/libboson-windows-x86_64.dll');
    }

    public function testWithOperatingSystemDoesNotChangeOriginal(): void
    {
        $detector = new LibraryDetector(OperatingSystem::Windows, CpuArchitecture::Amd64, DesktopEnvironment::Other);

        $changed = $detector->withOperatingSystem(OperatingSystem::MacOS);

        Assert::same($detector->name, 'libboson-windows-x86_64.dll');
        Assert::same($changed->name, 'libboson-darwin-universal.dylib');
    }

    public function testWithCpuArchitectureDoesNotChangeOriginal(): never
    {
        $detector = new LibraryDetector(OperatingSystem::Linux, CpuArchitecture::Amd64, DesktopEnvironment::GTK);

        $changed = $detector->withCpuArchitecture(CpuArchitecture::Arm64);

        Assert::same($detector->name, 'libboson-linux-gtk-x86_64.so');

        Expect::exception(UnsupportedArchitectureException::class);

        echo $changed->name;
    }

    public function testWithDesktopEnvironmentDoesNotChangeOriginal(): void
    {
        $detector = new LibraryDetector(OperatingSystem::Linux, CpuArchitecture::Amd64, DesktopEnvironment::GTK);

        $changed = $detector->withDesktopEnvironment(DesktopEnvironment::QT);

        Assert::same($detector->name, 'libboson-linux-gtk-x86_64.so');
        Assert::same($changed->name, 'libboson-linux-qt-x86_64.so');
    }
}
