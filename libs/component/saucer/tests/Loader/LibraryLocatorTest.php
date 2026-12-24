<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests\Loader;

use Boson\Component\Saucer\Loader\Library;
use Boson\Component\Saucer\Loader\LibraryLocator;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class LibraryLocatorTest
{
    #[DataSet([Library::WindowsX64], 'windows')]
    #[DataSet([Library::LinuxGtkX64], 'linux gtk')]
    #[DataSet([Library::LinuxQtX64], 'linux qt')]
    #[DataSet([Library::DarwinUniversal], 'macos')]
    public function testName(Library $library): void
    {
        $locator = new LibraryLocator($library);

        Assert::same($locator->name, $library->value);
    }

    public function testDefaultDirectory(): void
    {
        $locator = new LibraryLocator();

        Assert::same($locator->directory, LibraryLocator::DEFAULT_BIN_DIR);
    }

    public function testLocalDirectory(): void
    {
        $locator = new LibraryLocator(Library::WindowsX64, localDirectory: '/path/to/bin');

        Assert::same($locator->directory, '/path/to/bin');
        Assert::same((string) $locator, '/path/to/bin/libboson-windows-x86_64.dll');
    }
}
