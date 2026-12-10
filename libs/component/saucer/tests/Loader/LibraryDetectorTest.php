<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests\Loader;

use Boson\Component\Saucer\Loader\Library;
use Boson\Component\Saucer\Loader\LibraryDetector;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class LibraryDetectorTest
{
    #[DataSet([Library::WindowsX64], 'windows')]
    #[DataSet([Library::LinuxGtkX64], 'linux gtk')]
    #[DataSet([Library::LinuxQtX64], 'linux qt')]
    #[DataSet([Library::DarwinUniversal], 'macos')]
    public function testName(Library $library): void
    {
        $detector = new LibraryDetector($library);

        Assert::same($detector->name, $library->value);
    }

    public function testDefaultDirectory(): void
    {
        $detector = new LibraryDetector();

        Assert::same($detector->directory, LibraryDetector::DEFAULT_BIN_DIR);
    }

    public function testLocalDirectory(): void
    {
        $detector = new LibraryDetector(Library::WindowsX64, localDirectory: '/path/to/bin');

        Assert::same($detector->directory, '/path/to/bin');
        Assert::same((string) $detector, '/path/to/bin/libboson-windows-x86_64.dll');
    }
}
