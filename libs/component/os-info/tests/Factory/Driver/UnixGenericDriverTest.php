<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\UnixGenericDriver;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class UnixGenericDriverTest
{
    private UnixGenericDriver $driver;

    #[BeforeTest]
    protected function setUpUnixGenericDriver(): void
    {
        $this->driver = new UnixGenericDriver();
    }

    public function testTryGetVersionReturnsStringOrNull(): void
    {
        $family = new Family('test');
        $version = $this->driver->tryGetVersion($family);

        // Version can be null or a non-empty string
        if ($version !== null) {
            Assert::string($version);
            Assert::false(empty($version));
        }
    }

    public function testTryGetVersionMatchesExpectedPattern(): void
    {
        $family = new Family('test');
        $version = $this->driver->tryGetVersion($family);

        if ($version !== null) {
            // Should match the pattern: digits followed by optional dots and digits
            Assert::string($version)->matchesRegex('/^\d+(?:\.\d+){0,3}$/');
        }
    }

    public function testTryGetVersionExtractsVersionFromSystemRelease(): void
    {
        $family = new Family('test');
        $systemRelease = \php_uname('r');
        $version = $this->driver->tryGetVersion($family);

        if ($version !== null) {
            // The version should be a prefix of the system release
            Assert::string($systemRelease)->startsWith($version);
        }
    }

    public function testTryGetVersionWithComplexReleaseString(): void
    {
        $family = new Family('test');
        $version = $this->driver->tryGetVersion($family);

        if ($version !== null) {
            // Should not contain any non-numeric or non-dot characters
            Assert::string($version)->matchesRegex('/^[\d.]+$/');
        }
    }

    public function testTryGetVersionConsistency(): void
    {
        $family = new Family('test');
        $version1 = $this->driver->tryGetVersion($family);
        $version2 = $this->driver->tryGetVersion($family);

        // Should return the same result on subsequent calls
        Assert::same($version2, $version1);
    }
}
