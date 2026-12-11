<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\LinuxOsReleaseDriver;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Test;

#[Test]
final class LinuxOsReleaseDriverTest
{
    private const string STUBS = __DIR__ . '/../../Stub';

    public function testUbuntuIsRead(): void
    {
        $driver = new LinuxOsReleaseDriver(self::STUBS . '/ubuntu.os-release');

        Assert::same($driver->tryGetName(Family::Linux), 'Ubuntu');
        Assert::same($driver->tryGetVersion(Family::Linux), '20.04');
        Assert::same($driver->tryGetCodename(Family::Linux), 'Focal Fossa');
        Assert::null($driver->tryGetEdition(Family::Linux));
    }

    /**
     * The parentheses of the version contain the variant, not the codename.
     */
    public function testFedoraVariantIsEdition(): void
    {
        $driver = new LinuxOsReleaseDriver(self::STUBS . '/fedora.os-release');

        Assert::same($driver->tryGetName(Family::Linux), 'Fedora Linux');
        Assert::same($driver->tryGetVersion(Family::Linux), '39');
        Assert::null($driver->tryGetCodename(Family::Linux));
        Assert::same($driver->tryGetEdition(Family::Linux), 'Workstation Edition');
    }

    public function testFreeBsdIsRead(): void
    {
        $driver = new LinuxOsReleaseDriver(self::STUBS . '/bsd.os-release');

        Assert::same($driver->tryGetName(Family::BSD), 'FreeBSD');
        Assert::same($driver->tryGetVersion(Family::BSD), '13.2');
        Assert::null($driver->tryGetCodename(Family::BSD));
    }

    /**
     * The file is not an INI: the "yes" and "no" values are strings, and
     * the unquoted parentheses do not break the whole file.
     */
    public function testShellSyntaxIsParsed(): void
    {
        $driver = new LinuxOsReleaseDriver(self::STUBS . '/tricky.os-release');

        Assert::same($driver->tryGetName(Family::Linux), 'Tricky Linux');
        Assert::same($driver->tryGetVersion(Family::Linux), '2.0');
        Assert::same($driver->tryGetCodename(Family::Linux), 'Yes Man');
        Assert::same($driver->tryGetEdition(Family::Linux), 'Server Edition (beta)');
    }

    public function testRawCodenameIsUsedWithoutVersionCodename(): void
    {
        $pathname = self::temporary("VERSION=\"1.0\"\nVERSION_CODENAME=no\n");

        try {
            Assert::same(new LinuxOsReleaseDriver($pathname)->tryGetCodename(Family::Linux), 'no');
        } finally {
            \unlink($pathname);
        }
    }

    public function testNonNumericVersionIsReturnedAsIs(): void
    {
        $pathname = self::temporary("VERSION_ID=rolling\r\n");

        try {
            Assert::same(new LinuxOsReleaseDriver($pathname)->tryGetVersion(Family::Linux), 'rolling');
        } finally {
            \unlink($pathname);
        }
    }

    public function testWindowsIsIgnored(): void
    {
        $driver = new LinuxOsReleaseDriver(self::STUBS . '/ubuntu.os-release');

        Assert::null($driver->tryGetName(Family::Windows));
        Assert::null($driver->tryGetVersion(Family::Windows));
        Assert::null($driver->tryGetCodename(Family::Windows));
        Assert::null($driver->tryGetEdition(Family::Windows));
    }

    public function testMissingFileProvidesNothing(): void
    {
        $driver = new LinuxOsReleaseDriver(self::STUBS . '/missing.os-release');

        Assert::null($driver->tryGetName(Family::Linux));
        Assert::null($driver->tryGetVersion(Family::Linux));
        Assert::null($driver->tryGetCodename(Family::Linux));
        Assert::null($driver->tryGetEdition(Family::Linux));
    }

    /**
     * @return non-empty-string
     */
    private static function temporary(string $contents): string
    {
        $pathname = \tempnam(\sys_get_temp_dir(), 'os-release');

        if ($pathname === false || $pathname === '') {
            Assert::fail('Could not create the temporary file');
        }

        \file_put_contents($pathname, $contents);

        return $pathname;
    }
}
