<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\GenericDriver;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Standard;
use Boson\Component\OsInfo\Tests\Stub\RecordingFamily;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class GenericDriverTest
{
    private GenericDriver $driver;

    #[BeforeTest]
    protected function setUpGenericDriver(): void
    {
        $this->driver = new GenericDriver();
    }

    public function testTryGetNameReturnsNonEmptyString(): void
    {
        $family = new Family('test');
        $name = $this->driver->tryGetName($family);

        Assert::string($name);
        Assert::false(empty($name));
    }

    public function testTryGetNameReturnsSystemName(): void
    {
        $family = new Family('test');
        $name = $this->driver->tryGetName($family);

        // Should return the same as php_uname('s')
        Assert::same($name, \php_uname('s'));
    }

    public function testTryGetVersionReturnsNonEmptyString(): void
    {
        $family = new Family('test');
        $version = $this->driver->tryGetVersion($family);

        Assert::string($version);
        Assert::false(empty($version));
    }

    public function testTryGetVersionReturnsSystemRelease(): void
    {
        $family = new Family('test');
        $version = $this->driver->tryGetVersion($family);

        // Should return the same as php_uname('r')
        Assert::same($version, \php_uname('r'));
    }

    public function testTryGetStandardsWithUnixFamily(): void
    {
        $family = new RecordingFamily(answer: true);

        $standards = $this->driver->tryGetStandards($family);

        Assert::array($standards);
        Assert::count($standards, 1);
        Assert::contains($standards, Standard::Posix);
        Assert::true($family->hasCheckedOnly(Family::Unix));
    }

    public function testTryGetStandardsWithNonUnixFamily(): void
    {
        $family = new RecordingFamily(answer: false);

        $standards = $this->driver->tryGetStandards($family);

        Assert::array($standards);
        Assert::count($standards, 0);
        Assert::true($family->hasCheckedOnly(Family::Unix));
    }

    public function testTryGetStandardsWithLinuxFamily(): void
    {
        // Linux is a Unix family
        $family = new RecordingFamily(answer: true);

        $standards = $this->driver->tryGetStandards($family);

        Assert::array($standards);
        Assert::count($standards, 1);
        Assert::contains($standards, Standard::Posix);
        Assert::true($family->hasCheckedOnly(Family::Unix));
    }

    public function testTryGetStandardsWithWindowsFamily(): void
    {
        // Windows is not a Unix family
        $family = new RecordingFamily(answer: false);

        $standards = $this->driver->tryGetStandards($family);

        Assert::array($standards);
        Assert::count($standards, 0);
        Assert::true($family->hasCheckedOnly(Family::Unix));
    }
}
