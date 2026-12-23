<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Family\Factory;

use Boson\Component\OsInfo\Family\Factory\DefaultFamilyFactory;
use Boson\Component\OsInfo\FamilyInterface;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class DefaultFamilyFactoryTest
{
    private DefaultFamilyFactory $factory;

    #[BeforeTest]
    public function setUpFactory(): void
    {
        $this->factory = new DefaultFamilyFactory();
    }

    public function testCreateFamilyFromGlobalsReturnsFamilyInterface(): void
    {
        $family = $this->factory->createFamily();

        Assert::instanceOf($family, FamilyInterface::class);
    }

    public function testCreateFamilyFromGlobalsReturnsValidFamily(): void
    {
        $family = $this->factory->createFamily();

        Assert::false(empty($family->name));
        Assert::instanceOf($family, FamilyInterface::class);
    }
}
