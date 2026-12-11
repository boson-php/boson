<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\WindowsRegistryDriver;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Tests\Stub\InMemoryRegistry;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class WindowsRegistryDriverTest
{
    private const array WINDOWS_11 = [
        'ProductName' => 'Windows 10 Pro',
        'CurrentMajorVersionNumber' => 10,
        'CurrentMinorVersionNumber' => 0,
        'CurrentBuildNumber' => '22631',
        'EditionID' => 'Professional',
        'DisplayVersion' => '23H2',
        'ReleaseId' => '2009',
    ];

    public function testWindows11IsRead(): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry(self::WINDOWS_11));

        Assert::same($driver->tryGetName(Family::Windows), 'Windows 11');
        Assert::same($driver->tryGetVersion(Family::Windows), '10.0.22631');
        Assert::same($driver->tryGetCodename(Family::Windows), '23H2');
        Assert::same($driver->tryGetEdition(Family::Windows), 'Pro');
    }

    /**
     * Windows 11 keeps the "Windows 10" product name in the registry,
     * the first build of the Windows 11 is 22000.
     */
    #[DataSet(['Windows 10 Pro', '21999', 'Windows 10', 'Pro'], 'last windows 10 build')]
    #[DataSet(['Windows 10 Pro', '22000', 'Windows 11', 'Pro'], 'first windows 11 build')]
    #[DataSet(['Windows 10 Enterprise LTSC', '22000', 'Windows 11', 'Enterprise LTSC'], 'multiword edition')]
    #[DataSet(['Windows Server 2022 Datacenter', '22000', 'Windows Server 2022', 'Datacenter'], 'server')]
    #[DataSet(['Windows 10 Pro', '', 'Windows 10', 'Pro'], 'unknown build')]
    #[DataSet(['Windows 10 Pro', 'unknown', 'Windows 10', 'Pro'], 'non-numeric build')]
    public function testWindows11IsRenamed(string $product, string $build, string $name, string $edition): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry([
            ...self::WINDOWS_11,
            'ProductName' => $product,
            'CurrentBuildNumber' => $build,
        ]));

        Assert::same($driver->tryGetName(Family::Windows), $name);
        Assert::same($driver->tryGetEdition(Family::Windows), $edition);
    }

    /**
     * The identifier (like "Professional") is the edition of
     * the product name without the edition.
     */
    public function testEditionIdentifierIsFallback(): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry([
            ...self::WINDOWS_11,
            'ProductName' => 'Windows 11',
        ]));

        Assert::same($driver->tryGetEdition(Family::Windows), 'Professional');
    }

    /**
     * The "ReleaseId" (like "2004") is the codename before Windows 10 20H2.
     */
    public function testReleaseIdIsCodenameFallback(): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry([
            ...self::WINDOWS_11,
            'DisplayVersion' => '',
        ]));

        Assert::same($driver->tryGetCodename(Family::Windows), '2009');
    }

    /**
     * The version keys are missing before Windows 10.
     */
    #[DataSet(['CurrentMajorVersionNumber', 0], 'missing major')]
    #[DataSet(['CurrentBuildNumber', ''], 'missing build')]
    public function testIncompleteVersionIsUnknown(string $key, int|string $value): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry([
            ...self::WINDOWS_11,
            $key => $value,
        ]));

        Assert::null($driver->tryGetVersion(Family::Windows));
    }

    public function testEmptyRegistryProvidesNothing(): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry());

        Assert::null($driver->tryGetName(Family::Windows));
        Assert::null($driver->tryGetVersion(Family::Windows));
        Assert::null($driver->tryGetCodename(Family::Windows));
        Assert::null($driver->tryGetEdition(Family::Windows));
    }

    public function testOtherFamiliesAreIgnored(): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry(self::WINDOWS_11));

        Assert::null($driver->tryGetName(Family::Linux));
        Assert::null($driver->tryGetVersion(Family::Linux));
        Assert::null($driver->tryGetCodename(Family::Linux));
        Assert::null($driver->tryGetEdition(Family::Linux));
    }

    /**
     * Reads the real registry of Windows.
     */
    public function testVersionOfCurrentSystemMatchesPhp(): void
    {
        if (\PHP_OS_FAMILY !== 'Windows') {
            throw new SkipTest('The test requires Windows');
        }

        $expected = \sprintf('%d.%d.%d', \PHP_WINDOWS_VERSION_MAJOR, \PHP_WINDOWS_VERSION_MINOR, \PHP_WINDOWS_VERSION_BUILD);

        Assert::same(new WindowsRegistryDriver()->tryGetVersion(Family::Windows), $expected);
    }
}
