<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\WindowsGenericDriver;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Tests\Stub\RecordingFamily;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class WindowsGenericDriverTest
{
    private WindowsGenericDriver $driver;

    #[BeforeTest]
    protected function setUpWindowsGenericDriver(): void
    {
        $this->driver = new WindowsGenericDriver();
    }

    public function testTryGetNameWithWindowsFamily(): void
    {
        $family = new RecordingFamily(answer: true);

        $name = $this->driver->tryGetName($family);

        Assert::true($family->hasCheckedOnly(Family::Windows));

        // On Windows, should return a non-empty string
        if (\str_contains(\strtolower(\php_uname('s')), 'windows')) {
            Assert::string($name);
            Assert::false(empty($name));
        } else {
            // On non-Windows systems, might return null or empty string
            Assert::true($name === null || $name === '');
        }
    }

    public function testTryGetNameWithNonWindowsFamily(): void
    {
        $family = new RecordingFamily(answer: false);

        $name = $this->driver->tryGetName($family);

        Assert::null($name);
        Assert::true($family->hasCheckedOnly(Family::Windows));
    }

    public function testTryGetNameExtractsFromVersionString(): void
    {
        $family = new RecordingFamily(answer: true);

        $name = $this->driver->tryGetName($family);

        Assert::true($family->hasCheckedOnly(Family::Windows));

        if ($name !== null) {
            // Should be extracted from php_uname('v') using regex
            $versionString = \php_uname('v');
            Assert::string($versionString)->contains($name);
        }
    }

    public function testTryGetVersionWithWindowsFamily(): void
    {
        $family = new RecordingFamily(answer: true);

        $version = $this->driver->tryGetVersion($family);

        Assert::true($family->hasCheckedOnly(Family::Windows));

        if (\defined('PHP_WINDOWS_VERSION_MAJOR')
            && \defined('PHP_WINDOWS_VERSION_MINOR')
            && \defined('PHP_WINDOWS_VERSION_BUILD')
        ) {
            // Should return a version string in format major.minor.build
            Assert::string($version);
            Assert::false(empty($version));
            Assert::string($version)->matchesRegex('/^\d+\.\d+\.\d+$/');
        } else {
            // If constants are not defined, should return null
            Assert::null($version);
        }
    }

    public function testTryGetVersionWithNonWindowsFamily(): void
    {
        $family = new RecordingFamily(answer: false);

        $version = $this->driver->tryGetVersion($family);

        Assert::true($family->hasCheckedOnly(Family::Windows));

        // Should still check for Windows constants and return version if available
        if (\defined('PHP_WINDOWS_VERSION_MAJOR')
            && \defined('PHP_WINDOWS_VERSION_MINOR')
            && \defined('PHP_WINDOWS_VERSION_BUILD')
        ) {
            Assert::string($version);
            Assert::false(empty($version));
        } else {
            Assert::null($version);
        }
    }

    public function testTryGetVersionFormat(): void
    {
        $family = new RecordingFamily(answer: true);

        $version = $this->driver->tryGetVersion($family);

        Assert::true($family->hasCheckedOnly(Family::Windows));

        if ($version !== null) {
            $parts = \explode('.', $version);
            Assert::count($parts, 3);

            foreach ($parts as $part) {
                Assert::numeric($part);
                Assert::numeric((int) $part)->greaterThanOrEqual(0);
            }
        }
    }

    public function testTryGetVersionConsistency(): void
    {
        $family = new RecordingFamily(answer: true);

        $version1 = $this->driver->tryGetVersion($family);
        $version2 = $this->driver->tryGetVersion($family);

        // Should return the same result on subsequent calls
        Assert::same($version2, $version1);
        Assert::true($family->hasCheckedOnly(Family::Windows));
    }
}
