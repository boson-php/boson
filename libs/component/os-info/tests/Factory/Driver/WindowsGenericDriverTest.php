<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\WindowsGenericDriver;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Data\DataSet;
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
     * The product name is in the last parentheses at the end.
     */
    #[DataSet(['build 22631 (Windows 11 Pro)', 'Windows 11', 'Pro'], 'with edition')]
    #[DataSet(['build 26100 (Windows 11)', 'Windows 11', null], 'without edition')]
    #[DataSet(['build 1 (SP1) (Windows 7 Ultimate)', 'Windows 7', 'Ultimate'], 'last parentheses')]
    #[DataSet(['build 1 (Windows 7) SP1', null, null], 'parentheses not at the end')]
    #[DataSet(['build 1', null, null], 'no parentheses')]
    public function testProductNameIsReadFromSystemVersion(string $version, ?string $name, ?string $edition): void
    {
        $driver = new WindowsGenericDriver($version);

        Assert::same($driver->tryGetName(Family::Windows), $name);
        Assert::same($driver->tryGetEdition(Family::Windows), $edition);
    }

    /**
     * The information of the host Windows is not the information
     * of the "BOSON_OS_FAMILY" override.
     */
    public function testOtherFamiliesAreIgnored(): void
    {
        $driver = new WindowsGenericDriver('build 22631 (Windows 11 Pro)');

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
