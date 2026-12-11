<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;
use Boson\Component\OsInfo\OperatingSystem;
use Boson\Component\OsInfo\Standard;
use Boson\Component\OsInfo\StandardInterface;
use Testo\Assert;
use Testo\Test;

#[Test]
final class OperatingSystemTest
{
    public function testConstructorWithAllParameters(): void
    {
        $family = Family::Linux;
        $name = 'Ubuntu';
        $version = '22.04';
        $codename = 'Jammy Jellyfish';
        $edition = 'LTS';
        $standards = [Standard::Posix];

        $os = new OperatingSystem(
            family: $family,
            name: $name,
            version: $version,
            codename: $codename,
            edition: $edition,
            standards: $standards,
        );

        Assert::same($os->family, $family);
        Assert::same($os->name, $name);
        Assert::same($os->version, $version);
        Assert::same($os->codename, $codename);
        Assert::same($os->edition, $edition);
        Assert::same($os->standards, $standards);
    }

    public function testConstructorWithMinimalParameters(): void
    {
        $family = Family::Windows;
        $name = 'Windows';
        $version = '11';

        $os = new OperatingSystem(
            family: $family,
            name: $name,
            version: $version,
        );

        Assert::same($os->family, $family);
        Assert::same($os->name, $name);
        Assert::same($os->version, $version);
        Assert::null($os->codename);
        Assert::null($os->edition);
        Assert::same($os->standards, []);
    }

    /**
     * Like the rolling release of Arch Linux.
     */
    public function testVersionIsOptional(): void
    {
        $os = new OperatingSystem(family: Family::Linux, name: 'Arch Linux');

        Assert::null($os->version);
    }

    public function testConstructorWithEmptyStandards(): void
    {
        $family = Family::Darwin;
        $name = 'macOS';
        $version = '14.0';

        $os = new OperatingSystem(
            family: $family,
            name: $name,
            version: $version,
            standards: [],
        );

        Assert::same($os->standards, []);
    }

    public function testConstructorWithIterableStandards(): void
    {
        $family = Family::Linux;
        $name = 'CentOS';
        $version = '8';
        $standards = new \ArrayIterator([Standard::Posix]);

        $os = new OperatingSystem(
            family: $family,
            name: $name,
            version: $version,
            standards: $standards,
        );

        Assert::same($os->standards, [Standard::Posix]);
    }

    public function testIsSupportsWithSupportedStandard(): void
    {
        $os = new OperatingSystem(
            family: Family::Linux,
            name: 'Ubuntu',
            version: '22.04',
            standards: [Standard::Posix],
        );

        Assert::true($os->isSupports(Standard::Posix));
    }

    public function testIsSupportsWithUnsupportedStandard(): void
    {
        $os = new OperatingSystem(
            family: Family::Windows,
            name: 'Windows',
            version: '11',
            standards: [],
        );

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
            version: '22.04',
            standards: [Standard::Posix, $customStandard],
        );

        Assert::true($os->isSupports(Standard::Posix));
        Assert::true($os->isSupports($customStandard));
    }

    public function testCreateFromGlobalsReturnsSameInstanceOnSubsequentCalls(): void
    {
        $os1 = OperatingSystem::createFromGlobals();
        $os2 = OperatingSystem::createFromGlobals();

        Assert::same($os2, $os1);
    }

    public function testCreateFromGlobalsReturnsValidOperatingSystem(): void
    {
        $os = OperatingSystem::createFromGlobals();

        Assert::notBlank($os->name);
        Assert::notBlank($os->version);
        Assert::instanceOf($os->family, FamilyInterface::class);
    }
}
