<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory;

use Boson\Component\OsInfo\Factory\DefaultOperatingSystemFactory;
use Boson\Component\OsInfo\FamilyInterface;
use Boson\Component\OsInfo\Tests\Stub\RecordingFamilyFactory;
use Testo\Assert;
use Testo\Test;

#[Test]
final class DefaultOperatingSystemFactoryTest
{
    public function testConstructorWithDefaultFamilyFactory(): void
    {
        $factory = new DefaultOperatingSystemFactory();

        Assert::instanceOf($factory, DefaultOperatingSystemFactory::class);
    }

    public function testConstructorWithCustomFamilyFactory(): void
    {
        $familyFactory = new RecordingFamilyFactory();
        $factory = new DefaultOperatingSystemFactory($familyFactory);

        Assert::instanceOf($factory, DefaultOperatingSystemFactory::class);
    }

    public function testCreateOperatingSystemFromGlobalsReturnsValidOperatingSystem(): void
    {
        $factory = new DefaultOperatingSystemFactory();
        $os = $factory->createOperatingSystem();

        Assert::false(empty($os->name));
        Assert::false(empty($os->version));
        Assert::instanceOf($os->family, FamilyInterface::class);
    }
}
