<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\OperatingSystem;
use Boson\Component\OsInfo\Standard;
use Boson\Component\OsInfo\StandardInterface;
use Testo\Assert;
use Testo\Test;

#[Test]
final class OperatingSystemTest
{
    /**
     * The version is optional like of the rolling release of Arch Linux.
     */
    public function testOptionalInformationIsEmptyByDefault(): void
    {
        $os = new OperatingSystem(family: Family::Linux, name: 'Arch Linux');

        Assert::null($os->version);
        Assert::null($os->codename);
        Assert::null($os->edition);
        Assert::same($os->standards, []);
    }

    public function testIterableStandardsAreConvertedToList(): void
    {
        $os = new OperatingSystem(
            family: Family::Linux,
            name: 'CentOS',
            standards: new \ArrayIterator(['posix' => Standard::Posix]),
        );

        Assert::same($os->standards, [Standard::Posix]);
    }

    public function testIsSupportsWithSupportedStandard(): void
    {
        $os = new OperatingSystem(
            family: Family::Linux,
            name: 'Ubuntu',
            standards: [Standard::Posix],
        );

        Assert::true($os->isSupports(Standard::Posix));
    }

    public function testIsSupportsWithUnsupportedStandard(): void
    {
        $os = new OperatingSystem(family: Family::Windows, name: 'Windows 11');

        Assert::false($os->isSupports(Standard::Posix));
    }

    public function testIsSupportsWithMultipleStandards(): void
    {
        $customStandard = new class ('Custom') implements StandardInterface {
            use Standard\StandardImpl;
        };

        $os = new OperatingSystem(
            family: Family::Linux,
            name: 'Ubuntu',
            standards: [Standard::Posix, $customStandard],
        );

        Assert::true($os->isSupports(Standard::Posix));
        Assert::true($os->isSupports($customStandard));
    }
}
