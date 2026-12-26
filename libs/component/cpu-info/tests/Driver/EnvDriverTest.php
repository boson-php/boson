<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Factory\Driver\EnvDriver;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class EnvDriverTest
{
    /**
     * @var array<array-key, mixed>
     */
    private array $server = [];

    #[BeforeTest]
    public function backupServer(): void
    {
        $this->server = $_SERVER;
    }

    #[AfterTest]
    public function restoreServer(): void
    {
        $_SERVER = $this->server;
    }

    public function testDefaultOverrideVariablesAreRead(): void
    {
        $_SERVER[EnvDriver::DEFAULT_OVERRIDE_ENV_NAME] = 'Custom CPU';
        $_SERVER[EnvDriver::DEFAULT_OVERRIDE_ENV_VENDOR] = 'Custom Vendor';
        $_SERVER[EnvDriver::DEFAULT_OVERRIDE_ENV_CORES] = '6';
        $_SERVER[EnvDriver::DEFAULT_OVERRIDE_ENV_THREADS] = '12';

        $driver = EnvDriver::createForOverrideEnvVariables();

        Assert::same($driver->tryGetName(Architecture::Amd64), 'Custom CPU');
        Assert::same($driver->tryGetVendor(Architecture::Amd64), 'Custom Vendor');
        Assert::same($driver->tryGetCores(Architecture::Amd64), 6);
        Assert::same($driver->tryGetThreads(Architecture::Amd64), 12);
    }

    public function testMissingVariablesProvideNothing(): void
    {
        $driver = new EnvDriver(
            nameEnvVariableNames: ['BOSON_TEST_MISSING'],
            vendorEnvVariableNames: ['BOSON_TEST_MISSING'],
            coresEnvVariableNames: ['BOSON_TEST_MISSING'],
            threadsEnvVariableNames: ['BOSON_TEST_MISSING'],
        );

        Assert::null($driver->tryGetName(Architecture::Amd64));
        Assert::null($driver->tryGetVendor(Architecture::Amd64));
        Assert::null($driver->tryGetCores(Architecture::Amd64));
        Assert::null($driver->tryGetThreads(Architecture::Amd64));
    }

    public function testFirstNonEmptyVariableWins(): void
    {
        $_SERVER['BOSON_TEST_EMPTY'] = '';
        $_SERVER['BOSON_TEST_NOT_STRING'] = 42;
        $_SERVER['BOSON_TEST_NAME'] = 'name';

        $driver = new EnvDriver(nameEnvVariableNames: [
            'BOSON_TEST_EMPTY',
            'BOSON_TEST_NOT_STRING',
            'BOSON_TEST_NAME',
        ]);

        Assert::same($driver->tryGetName(Architecture::Amd64), 'name');
    }

    /**
     * The invalid value is ignored, so the next drivers detect the real count.
     */
    #[DataSet(['auto'])]
    #[DataSet(['0'])]
    #[DataSet(['-4'])]
    #[DataSet(['4 cores'])]
    #[DataSet(['1.5'])]
    public function testInvalidCountIsIgnored(string $value): void
    {
        $_SERVER['BOSON_TEST_COUNT'] = $value;

        $driver = new EnvDriver(
            coresEnvVariableNames: ['BOSON_TEST_COUNT'],
            threadsEnvVariableNames: ['BOSON_TEST_COUNT'],
        );

        Assert::null($driver->tryGetCores(Architecture::Amd64));
        Assert::null($driver->tryGetThreads(Architecture::Amd64));
    }

    /**
     * The "putenv()" at runtime does not change the "$_SERVER",
     * and the "$_SERVER" wins the process environment.
     */
    public function testProcessEnvironmentIsRead(): void
    {
        \putenv('BOSON_TEST_PUTENV_NAME=from putenv');
        \putenv('BOSON_TEST_PUTENV_CORES=6');
        \putenv('BOSON_TEST_PUTENV_VENDOR=from putenv');
        $_SERVER['BOSON_TEST_PUTENV_VENDOR'] = 'from server';

        try {
            $driver = new EnvDriver(
                nameEnvVariableNames: ['BOSON_TEST_PUTENV_NAME'],
                vendorEnvVariableNames: ['BOSON_TEST_PUTENV_VENDOR'],
                coresEnvVariableNames: ['BOSON_TEST_PUTENV_CORES'],
            );

            Assert::same($driver->tryGetName(Architecture::Amd64), 'from putenv');
            Assert::same($driver->tryGetVendor(Architecture::Amd64), 'from server');
            Assert::same($driver->tryGetCores(Architecture::Amd64), 6);
        } finally {
            \putenv('BOSON_TEST_PUTENV_NAME');
            \putenv('BOSON_TEST_PUTENV_CORES');
            \putenv('BOSON_TEST_PUTENV_VENDOR');
        }
    }

    /**
     * The invalid value of the first variable does not hide the valid one.
     */
    public function testInvalidCountFallsBackToNextVariable(): void
    {
        $_SERVER['BOSON_TEST_INVALID'] = 'auto';
        $_SERVER['BOSON_TEST_NOT_STRING'] = 4;
        $_SERVER['BOSON_TEST_VALID'] = '8';

        $driver = new EnvDriver(
            coresEnvVariableNames: ['BOSON_TEST_INVALID', 'BOSON_TEST_NOT_STRING', 'BOSON_TEST_VALID'],
            threadsEnvVariableNames: ['BOSON_TEST_MISSING', 'BOSON_TEST_INVALID', 'BOSON_TEST_VALID'],
        );

        Assert::same($driver->tryGetCores(Architecture::Amd64), 8);
        Assert::same($driver->tryGetThreads(Architecture::Amd64), 8);
    }
}
