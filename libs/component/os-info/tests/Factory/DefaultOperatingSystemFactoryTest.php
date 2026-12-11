<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory;

use Boson\Component\OsInfo\Factory\DefaultOperatingSystemFactory;
use Boson\Component\OsInfo\Factory\Driver\EnvDriver;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Family\Factory\FamilyFactoryInterface;
use Boson\Component\OsInfo\FamilyInterface;
use Testo\Assert;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class DefaultOperatingSystemFactoryTest
{
    private array $originalServer;

    #[BeforeTest]
    public function setUpEnvVariables(): void
    {
        $this->originalServer = $_SERVER;
    }

    #[AfterTest]
    public function rollbackEnvVariables(): void
    {
        $_SERVER = $this->originalServer;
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

    /**
     * The "BOSON_OS_*" overrides take precedence over the detection.
     */
    public function testEnvironmentOverridesDetection(): void
    {
        $_SERVER[EnvDriver::DEFAULT_OVERRIDE_ENV_NAME] = 'Test OS';
        $_SERVER[EnvDriver::DEFAULT_OVERRIDE_ENV_VERSION] = '42.0';
        $_SERVER[EnvDriver::DEFAULT_OVERRIDE_ENV_STANDARDS] = 'Custom';

        $os = new DefaultOperatingSystemFactory()->createOperatingSystem();

        Assert::same($os->name, 'Test OS');
        Assert::same($os->version, '42.0');
        Assert::count($os->standards, 1);
        Assert::same($os->standards[0]->name, 'Custom');
    }
}
