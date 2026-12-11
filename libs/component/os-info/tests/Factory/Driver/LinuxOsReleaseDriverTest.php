<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\LinuxOsReleaseDriver;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Lifecycle\AfterTest;
use Testo\Test;

#[Test]
final class LinuxOsReleaseDriverTest
{
    private const string STUBS = __DIR__ . '/../../Stub';

    /**
     * @var list<non-empty-string>
     */
    private array $temporary = [];

    #[AfterTest]
    public function removeTemporaryFiles(): void
    {
        foreach ($this->temporary as $pathname) {
            @\unlink($pathname);
        }

        $this->temporary = [];
    }

    public function testUbuntuIsRead(): void
    {
        $driver = new LinuxOsReleaseDriver([self::STUBS . '/ubuntu.os-release']);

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
        $driver = new LinuxOsReleaseDriver([self::STUBS . '/fedora.os-release']);

        Assert::same($driver->tryGetName(Family::Linux), 'Fedora Linux');
        Assert::same($driver->tryGetVersion(Family::Linux), '39');
        Assert::null($driver->tryGetCodename(Family::Linux));
        Assert::same($driver->tryGetEdition(Family::Linux), 'Workstation Edition');
    }

    public function testFreeBsdIsRead(): void
    {
        $driver = new LinuxOsReleaseDriver([self::STUBS . '/bsd.os-release']);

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
        $driver = new LinuxOsReleaseDriver([self::STUBS . '/tricky.os-release']);

        Assert::same($driver->tryGetName(Family::Linux), 'Tricky Linux');
        Assert::same($driver->tryGetVersion(Family::Linux), '2.0');
        Assert::same($driver->tryGetCodename(Family::Linux), 'Yes Man');
        Assert::same($driver->tryGetEdition(Family::Linux), 'Server Edition (beta)');
    }

    /**
     * The value is unquoted only if it is enclosed in the quotes entirely.
     */
    #[DataSet(['NAME="Linux"', 'Linux'], 'double quoted')]
    #[DataSet(["NAME='Linux'", 'Linux'], 'single quoted')]
    #[DataSet(['NAME="Li\"nux\\\\"', 'Li"nux\\'], 'double quoted escapes')]
    #[DataSet(["NAME='Li\\\"nux'", 'Li\\"nux'], 'single quoted without escapes')]
    #[DataSet(['NAME="Li"nux', '"Li"nux'], 'double quoted prefix')]
    #[DataSet(['NAME=Li"nux"', 'Li"nux"'], 'double quoted suffix')]
    #[DataSet(["NAME='Li'nux", "'Li'nux"], 'single quoted prefix')]
    #[DataSet(["NAME=Li'nux'", "Li'nux'"], 'single quoted suffix')]
    #[DataSet(["  NAME=Linux  \t", 'Linux'], 'surrounding whitespace')]
    public function testValueIsUnquoted(string $line, string $expected): void
    {
        $driver = new LinuxOsReleaseDriver([$this->temporary($line . "\n")]);

        Assert::same($driver->tryGetName(Family::Linux), $expected);
    }

    /**
     * The commented line is skipped even after the default value.
     */
    public function testCommentedValueIsSkipped(): void
    {
        $driver = new LinuxOsReleaseDriver([$this->temporary("NAME=Linux\n# NAME=Commented\n#NAME=Commented\n")]);

        Assert::same($driver->tryGetName(Family::Linux), 'Linux');
    }

    /**
     * The "\r\n" and "\r" line endings are supported.
     */
    public function testLineEndingsAreSupported(): void
    {
        $driver = new LinuxOsReleaseDriver([$this->temporary("NAME=Linux\r\nVERSION_ID=1.0\rVARIANT=Server\n")]);

        Assert::same($driver->tryGetName(Family::Linux), 'Linux');
        Assert::same($driver->tryGetVersion(Family::Linux), '1.0');
        Assert::same($driver->tryGetEdition(Family::Linux), 'Server');
    }

    /**
     * The numeric part of the version is returned, the non-numeric
     * version is returned as is.
     */
    #[DataSet(['22.04-lts', '22.04'], 'suffix')]
    #[DataSet(['1.2.3.4.5', '1.2.3.4'], 'four parts')]
    #[DataSet(['rolling', 'rolling'], 'non-numeric')]
    #[DataSet(['v1.2', 'v1.2'], 'numeric not at the start')]
    public function testVersionIsNumericPrefix(string $version, string $expected): void
    {
        $driver = new LinuxOsReleaseDriver([$this->temporary("VERSION_ID={$version}\n")]);

        Assert::same($driver->tryGetVersion(Family::Linux), $expected);
    }

    /**
     * The codename is in the last parentheses at the end of the version,
     * otherwise the "VERSION_CODENAME" is used.
     */
    #[DataSet(['1.0 (Foo)', 'Foo'], 'parentheses')]
    #[DataSet(['1.0 (Beta) (Foo)', 'Foo'], 'last parentheses')]
    #[DataSet(['1.0 (Foo) LTS', 'fallback'], 'parentheses not at the end')]
    #[DataSet(["1.0 (\xFF)", 'fallback'], 'invalid UTF-8')]
    #[DataSet(['1.0', 'fallback'], 'no parentheses')]
    public function testCodenameIsReadFromVersion(string $version, string $expected): void
    {
        $driver = new LinuxOsReleaseDriver([$this->temporary("VERSION=\"{$version}\"\nVERSION_CODENAME=fallback\n")]);

        Assert::same($driver->tryGetCodename(Family::Linux), $expected);
    }

    /**
     * The first readable file is read, like the "/usr/lib/os-release"
     * if the "/etc/os-release" does not exist.
     */
    public function testFirstReadableFileIsRead(): void
    {
        $first = $this->temporary("NAME=First\n");
        $second = $this->temporary("NAME=Second\n");

        $missing = new LinuxOsReleaseDriver([self::STUBS . '/missing.os-release', $second]);
        $both = new LinuxOsReleaseDriver([$first, $second]);

        Assert::same($missing->tryGetName(Family::Linux), 'Second');
        Assert::same($both->tryGetName(Family::Linux), 'First');
    }

    public function testNonUnixFamiliesAreIgnored(): void
    {
        // The file provides every value
        $driver = new LinuxOsReleaseDriver([self::STUBS . '/tricky.os-release']);

        Assert::null($driver->tryGetName(Family::Windows));
        Assert::null($driver->tryGetVersion(Family::Windows));
        Assert::null($driver->tryGetCodename(Family::Windows));
        Assert::null($driver->tryGetEdition(Family::Windows));
    }

    public function testMissingFileProvidesNothing(): void
    {
        $driver = new LinuxOsReleaseDriver([self::STUBS . '/missing.os-release']);

        Assert::null($driver->tryGetName(Family::Linux));
        Assert::null($driver->tryGetVersion(Family::Linux));
        Assert::null($driver->tryGetCodename(Family::Linux));
        Assert::null($driver->tryGetEdition(Family::Linux));
    }

    /**
     * @return non-empty-string
     */
    private function temporary(string $contents): string
    {
        $pathname = \tempnam(\sys_get_temp_dir(), 'os-release');

        if ($pathname === false || $pathname === '') {
            Assert::fail('Could not create the temporary file');
        }

        \file_put_contents($pathname, $contents);

        return $this->temporary[] = $pathname;
    }
}
