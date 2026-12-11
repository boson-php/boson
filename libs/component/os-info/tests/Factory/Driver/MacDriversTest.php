<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\MacLicenseAwareDriver;
use Boson\Component\OsInfo\Factory\Driver\MacSysVersionDriver;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class MacDriversTest
{
    private const string STUBS = __DIR__ . '/../../Stub';

    public function testModernSystemVersionIsRead(): void
    {
        $driver = new MacSysVersionDriver(self::STUBS . '/11.3.SystemVersion.plist');

        Assert::same($driver->tryGetName(Family::Darwin), 'macOS');
        Assert::same($driver->tryGetVersion(Family::Darwin), '11.3');
        Assert::same($driver->tryGetCodename(Family::Darwin), 'Big Sur');
    }

    public function testLegacySystemVersionIsRead(): void
    {
        $driver = new MacSysVersionDriver(self::STUBS . '/10.10.SystemVersion.plist');

        Assert::same($driver->tryGetName(Family::Darwin), 'Mac OS X');
        Assert::same($driver->tryGetVersion(Family::Darwin), '10.10.3');
        Assert::same($driver->tryGetCodename(Family::Darwin), 'Yosemite');
    }

    /**
     * The "10.1" is Puma, not Yosemite of the "10.10".
     */
    public function testCodenameIsMatchedByWholeVersionPart(): void
    {
        $pathname = self::temporary('10.1.5');

        try {
            Assert::same(new MacSysVersionDriver($pathname)->tryGetCodename(Family::Darwin), 'Puma');
        } finally {
            \unlink($pathname);
        }
    }

    /**
     * The codename is matched by the version prefix only.
     */
    public function testCodenameOfNonNumericVersionIsUnknown(): void
    {
        $pathname = self::temporary('beta14.0');

        try {
            Assert::null(new MacSysVersionDriver($pathname)->tryGetCodename(Family::Darwin));
        } finally {
            \unlink($pathname);
        }
    }

    public function testMissingKeyProvidesNothing(): void
    {
        $pathname = \tempnam(\sys_get_temp_dir(), 'plist');

        if ($pathname === false || $pathname === '') {
            Assert::fail('Could not create the temporary file');
        }

        \file_put_contents($pathname, "<?xml version=\"1.0\"?>\n<plist><dict>\n<key>ProductName</key>\n<string></string>\n</dict></plist>\n");

        try {
            $driver = new MacSysVersionDriver($pathname);

            Assert::null($driver->tryGetName(Family::Darwin));
            Assert::null($driver->tryGetVersion(Family::Darwin));
            Assert::null($driver->tryGetCodename(Family::Darwin));
        } finally {
            \unlink($pathname);
        }
    }

    /**
     * The license of the older systems is not uppercased.
     */
    public function testLicenseIsCaseInsensitive(): void
    {
        $pathname = self::license('{\\rtf1 Software License Agreement for OS X Yosemite\\par}');

        try {
            Assert::same(new MacLicenseAwareDriver($pathname)->tryGetCodename(Family::Darwin), 'Yosemite');
        } finally {
            \unlink($pathname);
        }
    }

    /**
     * The codename ends before the RTF control word or the line break.
     */
    #[DataSet(['{\\rtf1 SOFTWARE LICENSE AGREEMENT FOR macOS Sonoma\\par}', 'Sonoma'], 'control word')]
    #[DataSet(["SOFTWARE LICENSE AGREEMENT FOR macOS Big Sur\\\nmacOS\\par", 'Big Sur'], 'line break after')]
    #[DataSet(["SOFTWARE LICENSE AGREEMENT FOR macOS\nSonoma\\par", null], 'line break before')]
    #[DataSet(['{\\rtf1 SOFTWARE LICENSE AGREEMENT\\par}', null], 'no codename')]
    #[DataSet(['', null], 'empty')]
    public function testCodenameIsReadFromLicenseText(string $license, ?string $expected): void
    {
        $pathname = self::license($license);

        try {
            Assert::same(new MacLicenseAwareDriver($pathname)->tryGetCodename(Family::Darwin), $expected);
        } finally {
            \unlink($pathname);
        }
    }

    /**
     * The codename of the version released after the library
     * is provided by the {@see MacLicenseAwareDriver}.
     */
    public function testUnknownVersionHasNoCodename(): void
    {
        $pathname = self::temporary('99.0');

        try {
            Assert::null(new MacSysVersionDriver($pathname)->tryGetCodename(Family::Darwin));
        } finally {
            \unlink($pathname);
        }
    }

    public function testCodenameIsReadFromLicense(): void
    {
        $driver = new MacLicenseAwareDriver(self::STUBS . '/13.0.OSXSoftwareLicense.rtf');

        Assert::same($driver->tryGetCodename(Family::Darwin), 'Sequoia');
    }

    public function testOtherFamiliesAreIgnored(): void
    {
        $version = new MacSysVersionDriver(self::STUBS . '/11.3.SystemVersion.plist');
        $license = new MacLicenseAwareDriver(self::STUBS . '/13.0.OSXSoftwareLicense.rtf');

        Assert::null($version->tryGetName(Family::Linux));
        Assert::null($version->tryGetVersion(Family::Windows));
        Assert::null($version->tryGetCodename(Family::Linux));
        Assert::null($license->tryGetCodename(Family::Linux));
    }

    public function testMissingFilesProvideNothing(): void
    {
        Assert::null(new MacSysVersionDriver(self::STUBS . '/missing.plist')->tryGetVersion(Family::Darwin));
        Assert::null(new MacLicenseAwareDriver(self::STUBS . '/missing.rtf')->tryGetCodename(Family::Darwin));
    }

    /**
     * Reads the real files of the macOS CI runners.
     */
    public function testRealSystemVersionIsRead(): void
    {
        self::requireDarwin();

        $driver = new MacSysVersionDriver();

        Assert::same($driver->tryGetName(Family::Darwin), 'macOS');
        Assert::string((string) $driver->tryGetVersion(Family::Darwin))->matchesRegex('/^\d+\.\d+/');
        Assert::notNull($driver->tryGetCodename(Family::Darwin));
    }

    /**
     * Regression: the default path contained the shell-escaped
     * space ("Setup\ Assistant.app"), so the file was never found.
     *
     * Note: the location of the license file may change between the
     *       macOS versions, so the failure points to the new location.
     */
    public function testRealCodenameIsRead(): void
    {
        self::requireDarwin();

        Assert::notNull(new MacLicenseAwareDriver()->tryGetCodename(Family::Darwin));
    }

    /**
     * @return non-empty-string
     */
    private static function temporary(string $version): string
    {
        $pathname = \tempnam(\sys_get_temp_dir(), 'plist');

        if ($pathname === false || $pathname === '') {
            Assert::fail('Could not create the temporary file');
        }

        \file_put_contents($pathname, <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <plist version="1.0">
            <dict>
                <key>ProductName</key>
                <string>macOS</string>
                <key>ProductVersion</key>
                <string>{$version}</string>
            </dict>
            </plist>
            XML);

        return $pathname;
    }

    /**
     * @return non-empty-string
     */
    private static function license(string $contents): string
    {
        $pathname = \tempnam(\sys_get_temp_dir(), 'license');

        if ($pathname === false || $pathname === '') {
            Assert::fail('Could not create the temporary file');
        }

        \file_put_contents($pathname, $contents);

        return $pathname;
    }

    private static function requireDarwin(): void
    {
        if (\PHP_OS_FAMILY !== 'Darwin') {
            throw new SkipTest('The test requires macOS');
        }
    }
}
