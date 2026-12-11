<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory;

use Boson\Component\OsInfo\Factory\DefaultOperatingSystemFactory;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Family\Factory\FamilyFactoryInterface;
use Boson\Component\OsInfo\FamilyInterface;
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

    public function testCustomFamilyFactoryIsUsed(): void
    {
        $family = new Family('Test');

        $familyFactory = new readonly class ($family) implements FamilyFactoryInterface {
            public function __construct(
                private FamilyInterface $family,
            ) {}

            public function createFamily(): FamilyInterface
            {
                return $this->family;
            }
        };

        $os = new DefaultOperatingSystemFactory($familyFactory)->createOperatingSystem();

        Assert::same($os->family, $family);
    }

    public function testCreateOperatingSystemFromGlobalsReturnsValidOperatingSystem(): void
    {
        $factory = new DefaultOperatingSystemFactory();
        $os = $factory->createOperatingSystem();

        Assert::notBlank($os->name);
        Assert::notBlank($os->version);
        Assert::instanceOf($os->family, FamilyInterface::class);
    }
}
