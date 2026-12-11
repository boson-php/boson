<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\WindowsRegistryDriver;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Test;

/**
 * Reads the real registry of Windows.
 */
#[Test]
final class WindowsRegistryDriverTest
{
    public function testVersionMatchesPhp(): void
    {
        self::requireWindows();

        $expected = \sprintf('%d.%d.%d', \PHP_WINDOWS_VERSION_MAJOR, \PHP_WINDOWS_VERSION_MINOR, \PHP_WINDOWS_VERSION_BUILD);

        Assert::same(new WindowsRegistryDriver()->tryGetVersion(Family::Windows), $expected);
    }

    public function testNameIsRead(): void
    {
        self::requireWindows();

        $name = new WindowsRegistryDriver()->tryGetName(Family::Windows);

        Assert::notNull($name);
        // The name without the edition, like "Windows 11"
        Assert::string($name)->matchesRegex('/^Windows(?: Server)? [\d.]+(?: R2)?$/');

        // The registry keeps the "Windows 10" name on Windows 11
        if (\PHP_WINDOWS_VERSION_BUILD >= 22000) {
            Assert::string($name)->notStartsWith('Windows 10');
        }
    }

    /**
     * The feature update name, like "23H2" or "2004".
     */
    public function testCodenameIsRead(): void
    {
        self::requireWindows();

        $codename = new WindowsRegistryDriver()->tryGetCodename(Family::Windows);

        Assert::notNull($codename);
        Assert::string($codename)->matchesRegex('/^(?:\d{2}H\d|\d{4})$/');
    }

    public function testEditionIsRead(): void
    {
        self::requireWindows();

        Assert::notBlank(new WindowsRegistryDriver()->tryGetEdition(Family::Windows));
    }

    /**
     * The "BOSON_OS_FAMILY=Windows" override on another system
     * must not fail on the missing library.
     */
    public function testMissingLibraryIsIgnored(): void
    {
        if (\PHP_OS_FAMILY === 'Windows') {
            throw new SkipTest('The test requires the system without Windows libraries');
        }

        $driver = new WindowsRegistryDriver();

        Assert::null($driver->tryGetName(Family::Windows));
        Assert::null($driver->tryGetVersion(Family::Windows));
        Assert::null($driver->tryGetCodename(Family::Windows));
        Assert::null($driver->tryGetEdition(Family::Windows));
    }

    public function testOtherFamiliesAreIgnored(): void
    {
        $driver = new WindowsRegistryDriver();

        Assert::null($driver->tryGetName(Family::Linux));
        Assert::null($driver->tryGetVersion(Family::Darwin));
    }

    private static function requireWindows(): void
    {
        if (\PHP_OS_FAMILY !== 'Windows') {
            throw new SkipTest('The test requires Windows');
        }
    }
}
