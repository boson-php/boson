<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Factory\Driver\WindowsRegistryDriver;
use Boson\Component\CpuInfo\Factory\Driver\WindowsSysInfoDriver;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Test;

/**
 * Reads the real system information of Windows.
 */
#[Test]
final class WindowsDriversTest
{
    public function testVendorIsReadFromRegistry(): void
    {
        $this->skipUnlessWindows();

        $vendor = new WindowsRegistryDriver()->tryGetVendor(Architecture::Amd64);

        Assert::notBlank($vendor);
        Assert::same($vendor, \trim($vendor));
    }

    public function testNameIsReadFromRegistry(): void
    {
        $this->skipUnlessWindows();

        $name = new WindowsRegistryDriver()->tryGetName(Architecture::Amd64);

        Assert::notNull($name);
        Assert::same($name, \trim($name));
        Assert::false(\str_contains($name, "\0"));
    }

    /**
     * The `NUMBER_OF_PROCESSORS` is set by the system and contains the
     * processors of one processor group (up to 64), while the driver
     * counts the processors of all groups.
     */
    public function testThreadsAreNotLessThanEnvironment(): void
    {
        $this->skipUnlessWindows();

        $expected = \getenv('NUMBER_OF_PROCESSORS');

        if ($expected === false) {
            throw new SkipTest('The NUMBER_OF_PROCESSORS is not set');
        }

        $threads = new WindowsSysInfoDriver()->tryGetThreads(Architecture::Amd64);

        Assert::notNull($threads);
        Assert::true($threads >= (int) $expected, \sprintf('%d threads, %s expected', $threads, $expected));
    }

    public function testCoresAreNotMoreThanThreads(): void
    {
        $this->skipUnlessWindows();

        $driver = new WindowsSysInfoDriver();

        $cores = $driver->tryGetCores(Architecture::Amd64);
        $threads = $driver->tryGetThreads(Architecture::Amd64);

        Assert::notNull($cores);
        Assert::notNull($threads);
        Assert::true($cores >= 1);
        Assert::true($cores <= $threads, \sprintf('%d cores, %d threads', $cores, $threads));
    }

    private function skipUnlessWindows(): void
    {
        if (\PHP_OS_FAMILY !== 'Windows') {
            throw new SkipTest('The Windows drivers require Windows');
        }
    }
}
