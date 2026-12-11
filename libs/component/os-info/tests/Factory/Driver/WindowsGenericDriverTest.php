<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\WindowsGenericDriver;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class WindowsGenericDriverTest
{
    private WindowsGenericDriver $driver;

    #[BeforeTest]
    public function setUpWindowsGenericDriver(): void
    {
        $this->driver = new WindowsGenericDriver();
    }

    public function testTryGetNameWithWindowsFamily(): void
    {
        $family = Family::Windows;

        $name = $this->driver->tryGetName($family);

        // On Windows, should return a non-empty string
        if (\str_contains(\strtolower(\php_uname('s')), 'windows')) {
            Assert::string($name);
            Assert::notBlank($name);
        } else {
            // On non-Windows systems, might return null or empty string
            Assert::true($name === null || $name === '');
        }
    }

    public function testTryGetEditionWithNonWindowsFamily(): void
    {
        Assert::null($this->driver->tryGetEdition(Family::Linux));
    }

    public function testTryGetNameWithNonWindowsFamily(): void
    {
        $family = Family::Linux;

        $name = $this->driver->tryGetName($family);

        Assert::null($name);
    }

    public function testTryGetNameExtractsFromVersionString(): void
    {
        $family = Family::Windows;

        $name = $this->driver->tryGetName($family);

        if ($name !== null) {
            // Should be extracted from php_uname('v') using regex
            $versionString = \php_uname('v');
            Assert::string($versionString)->contains($name);
        }
    }

    public function testTryGetVersionWithWindowsFamily(): void
    {
        $family = Family::Windows;

        $version = $this->driver->tryGetVersion($family);

        if (\defined('PHP_WINDOWS_VERSION_MAJOR')
            && \defined('PHP_WINDOWS_VERSION_MINOR')
            && \defined('PHP_WINDOWS_VERSION_BUILD')
        ) {
            // Should return a version string in format major.minor.build
            Assert::string($version);
            Assert::notBlank($version);
            Assert::string($version)->matchesRegex('/^\d+\.\d+\.\d+$/');
        } else {
            // If constants are not defined, should return null
            Assert::null($version);
        }
    }

    public function testTryGetVersionWithNonWindowsFamily(): void
    {
        $family = Family::Linux;

        $version = $this->driver->tryGetVersion($family);

        // The version of the host Windows is not the version
        // of the "BOSON_OS_FAMILY" override
        Assert::null($version);
    }

    public function testTryGetVersionFormat(): void
    {
        $family = Family::Windows;

        $version = $this->driver->tryGetVersion($family);

        if ($version !== null) {
            $parts = \explode('.', $version);
            Assert::count($parts, 3);

            foreach ($parts as $part) {
                Assert::numeric($part);
                Assert::true((int) $part >= 0);
            }
        }
    }

    public function testTryGetVersionConsistency(): void
    {
        $family = Family::Windows;

        $version1 = $this->driver->tryGetVersion($family);
        $version2 = $this->driver->tryGetVersion($family);

        // Should return the same result on subsequent calls
        Assert::same($version2, $version1);
    }
}
