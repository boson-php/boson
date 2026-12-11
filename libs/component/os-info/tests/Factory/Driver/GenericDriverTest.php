<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\GenericDriver;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Standard;
use Testo\Assert;
use Testo\Test;

#[Test]
final class GenericDriverTest
{
    public function testNameIsSystemName(): void
    {
        Assert::same(new GenericDriver()->tryGetName(new Family('Test')), \php_uname('s'));
    }

    /**
     * The kernel release is the system version (like "13.2-RELEASE"
     * of FreeBSD), the numeric part of it is returned.
     */
    public function testVersionIsNumericPrefixOfKernelRelease(): void
    {
        $version = new GenericDriver()->tryGetVersion(Family::BSD);

        Assert::notNull($version);
        Assert::string(\php_uname('r'))->startsWith($version);

        if (\preg_match('/^\d/', \php_uname('r')) === 1) {
            Assert::string($version)->matchesRegex('/^\d+(?:\.\d+){0,3}$/');
        }
    }

    public function testVersionOfUnknownFamilyIsKernelRelease(): void
    {
        Assert::notNull(new GenericDriver()->tryGetVersion(new Family('Test')));
    }

    /**
     * The kernels of Linux and Darwin are versioned
     * separately of the systems.
     */
    public function testKernelVersionIsNotSystemVersion(): void
    {
        $driver = new GenericDriver();

        Assert::null($driver->tryGetVersion(Family::Linux));
        Assert::null($driver->tryGetVersion(new Family('linux')));
        Assert::null($driver->tryGetVersion(Family::Darwin));
    }

    public function testUnixSupportsPosix(): void
    {
        $driver = new GenericDriver();

        Assert::same($driver->tryGetStandards(Family::Unix), [Standard::Posix]);
        Assert::same($driver->tryGetStandards(Family::Linux), [Standard::Posix]);
        Assert::same($driver->tryGetStandards(Family::Solaris), [Standard::Posix]);
    }

    public function testWindowsSupportsNothing(): void
    {
        Assert::same(new GenericDriver()->tryGetStandards(Family::Windows), []);
    }
}
