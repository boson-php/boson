<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Family\Factory;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Family\Factory\DefaultFamilyFactory;
use Boson\Component\OsInfo\Family\Factory\EnvFamilyFactory;
use Testo\Assert;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class DefaultFamilyFactoryTest
{
    private array $originalServer;

    #[BeforeTest]
    public function setUpEnvVariables(): void
    {
        $this->originalServer = $_SERVER;

        unset($_SERVER[EnvFamilyFactory::DEFAULT_OVERRIDE_ENV_FAMILY]);
    }

    #[AfterTest]
    public function rollbackEnvVariables(): void
    {
        $_SERVER = $this->originalServer;
    }

    public function testFamilyOfCurrentSystemIsDetected(): void
    {
        Assert::same(new DefaultFamilyFactory()->createFamily()->name, \PHP_OS_FAMILY);
    }

    public function testFamilyIsOverriddenByEnvironment(): void
    {
        $_SERVER[EnvFamilyFactory::DEFAULT_OVERRIDE_ENV_FAMILY] = 'solaris';

        Assert::same(new DefaultFamilyFactory()->createFamily(), Family::Solaris);
    }
}
