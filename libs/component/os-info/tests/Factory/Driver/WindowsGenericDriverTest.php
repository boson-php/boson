<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\WindowsGenericDriver;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Test;

/**
 * Reads the real information of Windows provided by PHP.
 */
#[Test]
final class WindowsGenericDriverTest
{
    /**
     * The name is the product name of the "build 22631 (Windows 11 Pro)".
     */
    public function testNameIsRead(): void
    {
        self::requireWindows();

        $name = new WindowsGenericDriver()->tryGetName(Family::Windows);

        Assert::notNull($name);
        Assert::string($name)->startsWith('Windows');
        Assert::string(\php_uname('v'))->contains($name);
    }

    public function testVersionMatchesPhp(): void
    {
        self::requireWindows();

        $expected = \sprintf('%d.%d.%d', \PHP_WINDOWS_VERSION_MAJOR, \PHP_WINDOWS_VERSION_MINOR, \PHP_WINDOWS_VERSION_BUILD);

        Assert::same(new WindowsGenericDriver()->tryGetVersion(Family::Windows), $expected);
    }

    /**
     * The information of the host Windows is not the information
     * of the "BOSON_OS_FAMILY" override.
     */
    public function testOtherFamiliesAreIgnored(): void
    {
        $driver = new WindowsGenericDriver();

        Assert::null($driver->tryGetName(Family::Linux));
        Assert::null($driver->tryGetVersion(Family::Linux));
        Assert::null($driver->tryGetEdition(Family::Linux));
    }

    private static function requireWindows(): void
    {
        if (\PHP_OS_FAMILY !== 'Windows') {
            throw new SkipTest('The test requires Windows');
        }
    }
}
