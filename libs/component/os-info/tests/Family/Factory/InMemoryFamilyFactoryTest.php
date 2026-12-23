<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Family\Factory;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Family\Factory\InMemoryFamilyFactory;
use Boson\Component\OsInfo\FamilyInterface;
use Boson\Component\OsInfo\Tests\Stub\RecordingFamilyFactory;
use Testo\Assert;
use Testo\Test;

#[Test]
final class InMemoryFamilyFactoryTest
{
    public function testConstructorWithDelegate(): void
    {
        $delegate = new RecordingFamilyFactory();
        $factory = new InMemoryFamilyFactory($delegate);

        Assert::instanceOf($factory, InMemoryFamilyFactory::class);
    }

    public function testCreateFamilyFromGlobalsCallsDelegate(): void
    {
        $expectedFamily = new Family('expected');
        $delegate = new RecordingFamilyFactory($expectedFamily);

        $factory = new InMemoryFamilyFactory($delegate);
        $family = $factory->createFamily();

        Assert::same($family, $expectedFamily);
        Assert::same($delegate->calls, 1);
    }

    public function testCreateFamilyFromGlobalsCachesResult(): void
    {
        $expectedFamily = new Family('expected');
        $delegate = new RecordingFamilyFactory($expectedFamily);

        $factory = new InMemoryFamilyFactory($delegate);

        // First call should call delegate
        $family1 = $factory->createFamily();

        // Second call should return cached result
        $family2 = $factory->createFamily();

        Assert::same($family1, $expectedFamily);
        Assert::same($family2, $expectedFamily);
        Assert::same($family2, $family1);
        Assert::same($delegate->calls, 1);
    }

    public function testCreateFamilyFromGlobalsReturnsFamilyInterface(): void
    {
        $expectedFamily = new Family('expected');
        $delegate = new RecordingFamilyFactory($expectedFamily);

        $factory = new InMemoryFamilyFactory($delegate);
        $family = $factory->createFamily();

        Assert::instanceOf($family, FamilyInterface::class);
    }
}
