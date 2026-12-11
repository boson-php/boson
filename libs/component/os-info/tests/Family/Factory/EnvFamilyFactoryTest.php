<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Family\Factory;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Family\Factory\EnvFamilyFactory;
use Boson\Component\OsInfo\Family\Factory\GenericFamilyFactory;
use Testo\Assert;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class EnvFamilyFactoryTest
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

    public function testBuiltinFamilyIsOverridden(): void
    {
        $_SERVER['TEST_FAMILY'] = 'darwin';

        $family = new EnvFamilyFactory(new GenericFamilyFactory('Windows'), ['TEST_FAMILY'])
            ->createFamily();

        Assert::same($family, Family::Darwin);
    }

    public function testCustomFamilyIsOverridden(): void
    {
        $_SERVER['TEST_FAMILY'] = 'Haiku';

        $family = new EnvFamilyFactory(new GenericFamilyFactory('Windows'), ['TEST_FAMILY'])
            ->createFamily();

        Assert::same($family->name, 'Haiku');
        Assert::null($family->parent);
    }

    public function testMissingVariableIsDelegated(): void
    {
        $_SERVER['TEST_FAMILY'] = '';

        $family = new EnvFamilyFactory(new GenericFamilyFactory('Windows'), ['TEST_FAMILY', 'NONEXISTENT'])
            ->createFamily();

        Assert::same($family, Family::Windows);
    }

    /**
     * The "putenv()" at runtime does not change the "$_SERVER".
     */
    public function testProcessEnvironmentIsRead(): void
    {
        \putenv('BOSON_TEST_PUTENV_FAMILY=bsd');

        try {
            $family = new EnvFamilyFactory(new GenericFamilyFactory('Windows'), ['BOSON_TEST_PUTENV_FAMILY'])
                ->createFamily();
        } finally {
            \putenv('BOSON_TEST_PUTENV_FAMILY');
        }

        Assert::same($family, Family::BSD);
    }

    public function testDefaultVariableIsUsed(): void
    {
        $_SERVER[EnvFamilyFactory::DEFAULT_OVERRIDE_ENV_FAMILY] = 'Solaris';

        $family = EnvFamilyFactory::createForOverrideEnvVariables(new GenericFamilyFactory('Windows'))
            ->createFamily();

        Assert::same($family, Family::Solaris);
    }
}
