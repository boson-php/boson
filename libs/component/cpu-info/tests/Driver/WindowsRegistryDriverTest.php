<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Factory\Driver\WindowsRegistry\Advapi32Registry;
use Boson\Component\CpuInfo\Factory\Driver\WindowsRegistryDriver;
use Boson\Component\CpuInfo\Tests\Stub\InMemoryRegistry;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class WindowsRegistryDriverTest
{
    public function testValuesAreRead(): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry([
            'VendorIdentifier' => 'GenuineIntel',
            'ProcessorNameString' => 'Intel(R) Core(TM) i7-8700K CPU @ 3.70GHz',
        ]));

        Assert::same($driver->tryGetVendor(Architecture::Amd64), 'GenuineIntel');
        Assert::same($driver->tryGetName(Architecture::Amd64), 'Intel(R) Core(TM) i7-8700K CPU @ 3.70GHz');
    }

    /**
     * Some Intel CPUs pad the name with the leading spaces.
     */
    #[DataSet(['        Intel(R) Xeon(R) CPU', 'Intel(R) Xeon(R) CPU'], 'leading spaces')]
    #[DataSet(['AMD Ryzen 9 5900X 12-Core Processor  ', 'AMD Ryzen 9 5900X 12-Core Processor'], 'trailing spaces')]
    #[DataSet(['   ', null], 'spaces only')]
    #[DataSet(['', null], 'missing')]
    public function testNameIsTrimmed(string $value, ?string $expected): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry([
            'ProcessorNameString' => $value,
            'VendorIdentifier' => $value,
        ]));

        Assert::same($driver->tryGetName(Architecture::Amd64), $expected);
        Assert::same($driver->tryGetVendor(Architecture::Amd64), $expected);
    }

    public function testMissingValueOfRealRegistryIsEmpty(): void
    {
        $registry = new Advapi32Registry('HARDWARE\DESCRIPTION\System\CentralProcessor\0');

        Assert::same($registry->readString('BosonMissingValue'), '');
    }

    /**
     * The library is missing on any OS except Windows.
     */
    public function testMissingLibraryReadsNothing(): void
    {
        if (\PHP_OS_FAMILY === 'Windows') {
            throw new SkipTest('The advapi32 library exists on Windows');
        }

        $registry = new Advapi32Registry('HARDWARE\DESCRIPTION\System\CentralProcessor\0');

        Assert::same($registry->readString('ProcessorNameString'), '');
    }
}
