<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Family\Factory;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Family\Factory\FamilyFactoryInterface;
use Boson\Component\OsInfo\Family\Factory\InMemoryFamilyFactory;
use Boson\Component\OsInfo\FamilyInterface;
use Testo\Assert;
use Testo\Test;

#[Test]
final class InMemoryFamilyFactoryTest
{
    public function testCreateFamilyCallsDelegate(): void
    {
        $expectedFamily = new Family('Test');
        $delegate = self::delegate($expectedFamily);

        $family = new InMemoryFamilyFactory($delegate)->createFamily();

        Assert::same($family, $expectedFamily);
        Assert::same($delegate->calls, 1);
    }

    public function testCreateFamilyCachesResult(): void
    {
        $expectedFamily = new Family('Test');
        $delegate = self::delegate($expectedFamily);

        $factory = new InMemoryFamilyFactory($delegate);

        Assert::same($factory->createFamily(), $expectedFamily);
        Assert::same($factory->createFamily(), $expectedFamily);
        Assert::same($delegate->calls, 1);
    }

    /**
     * @return FamilyFactoryInterface&object{calls: int}
     */
    private static function delegate(FamilyInterface $family): FamilyFactoryInterface
    {
        return new class ($family) implements FamilyFactoryInterface {
            public int $calls = 0;

            public function __construct(
                private readonly FamilyInterface $family,
            ) {}

            public function createFamily(): FamilyInterface
            {
                ++$this->calls;

                return $this->family;
            }
        };
    }
}
