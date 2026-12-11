<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver\WindowsRegistry;

use Boson\Component\OsInfo\Factory\Driver\WindowsRegistry\Advapi32Registry;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Test;

/**
 * Reads the real registry of Windows.
 */
#[Test]
final class Advapi32RegistryTest
{
    private const string KEY = 'SOFTWARE\Microsoft\Windows NT\CurrentVersion';

    public function testStringIsRead(): void
    {
        self::requireWindows();

        $registry = new Advapi32Registry(self::KEY);

        Assert::same($registry->readString('CurrentBuildNumber'), (string) \PHP_WINDOWS_VERSION_BUILD);
        Assert::string($registry->readString('ProductName'))->startsWith('Windows');
    }

    public function testDwordIsRead(): void
    {
        self::requireWindows();

        $registry = new Advapi32Registry(self::KEY);

        Assert::same($registry->readDword('CurrentMajorVersionNumber'), \PHP_WINDOWS_VERSION_MAJOR);
        Assert::same($registry->readDword('CurrentMinorVersionNumber'), \PHP_WINDOWS_VERSION_MINOR);
    }

    /**
     * The value of another type is not converted.
     */
    public function testValueOfAnotherTypeIsNotRead(): void
    {
        self::requireWindows();

        $registry = new Advapi32Registry(self::KEY);

        Assert::same($registry->readString('CurrentMajorVersionNumber'), '');
        Assert::same($registry->readDword('CurrentBuildNumber'), 0);
    }

    public function testMissingValueIsNotRead(): void
    {
        self::requireWindows();

        $registry = new Advapi32Registry(self::KEY);

        Assert::same($registry->readString('BosonMissingValue'), '');
        Assert::same($registry->readDword('BosonMissingValue'), 0);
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

        $registry = new Advapi32Registry(self::KEY);

        Assert::same($registry->readString('ProductName'), '');
        Assert::same($registry->readDword('CurrentMajorVersionNumber'), 0);
    }

    private static function requireWindows(): void
    {
        if (\PHP_OS_FAMILY !== 'Windows') {
            throw new SkipTest('The test requires Windows');
        }
    }
}
