<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\EnvDriver;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Standard;
use Testo\Assert;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class EnvDriverTest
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

    /**
     * Each value is read from its own variable.
     */
    public function testOverrideEnvVariablesAreRead(): void
    {
        $_SERVER['BOSON_OS_NAME'] = 'TestOS';
        $_SERVER['BOSON_OS_VERSION'] = '1.0.0';
        $_SERVER['BOSON_OS_CODENAME'] = 'TestCodename';
        $_SERVER['BOSON_OS_EDITION'] = 'TestEdition';
        $_SERVER['BOSON_OS_STANDARDS'] = 'posix';

        $driver = EnvDriver::createForOverrideEnvVariables();
        $family = new Family('Test');

        Assert::same($driver->tryGetName($family), 'TestOS');
        Assert::same($driver->tryGetVersion($family), '1.0.0');
        Assert::same($driver->tryGetCodename($family), 'TestCodename');
        Assert::same($driver->tryGetEdition($family), 'TestEdition');
        Assert::same($driver->tryGetStandards($family), [Standard::Posix]);
    }

    public function testTryGetNameWithEnvironmentVariable(): void
    {
        $_SERVER['TEST_NAME'] = 'TestOS';
        $driver = new EnvDriver(nameEnvVariableNames: ['TEST_NAME']);

        Assert::same($driver->tryGetName(new Family('Test')), 'TestOS');
    }

    /**
     * The empty variable is skipped.
     */
    public function testTryGetNameWithMultipleEnvironmentVariables(): void
    {
        $_SERVER['TEST_NAME1'] = '';
        $_SERVER['TEST_NAME2'] = 'TestOS';
        $driver = new EnvDriver(nameEnvVariableNames: ['TEST_NAME1', 'TEST_NAME2']);

        Assert::same($driver->tryGetName(new Family('Test')), 'TestOS');
    }

    /**
     * The "putenv()" at runtime does not change the "$_SERVER",
     * and the "$_SERVER" wins the process environment.
     */
    public function testProcessEnvironmentIsRead(): void
    {
        \putenv('BOSON_TEST_PUTENV_NAME=from putenv');
        \putenv('BOSON_TEST_PUTENV_VERSION=from putenv');
        $_SERVER['BOSON_TEST_PUTENV_VERSION'] = 'from server';

        try {
            $driver = new EnvDriver(
                nameEnvVariableNames: ['BOSON_TEST_PUTENV_NAME'],
                versionEnvVariableNames: ['BOSON_TEST_PUTENV_VERSION'],
            );

            Assert::same($driver->tryGetName(new Family('Test')), 'from putenv');
            Assert::same($driver->tryGetVersion(new Family('Test')), 'from server');
        } finally {
            \putenv('BOSON_TEST_PUTENV_NAME');
            \putenv('BOSON_TEST_PUTENV_VERSION');
        }
    }

    public function testTryGetNameWithNoEnvironmentVariable(): void
    {
        $driver = new EnvDriver(nameEnvVariableNames: ['NONEXISTENT']);

        Assert::null($driver->tryGetName(new Family('Test')));
    }

    public function testTryGetVersionWithEnvironmentVariable(): void
    {
        $_SERVER['TEST_VERSION'] = '1.0.0';
        $driver = new EnvDriver(versionEnvVariableNames: ['TEST_VERSION']);

        Assert::same($driver->tryGetVersion(new Family('Test')), '1.0.0');
    }

    public function testTryGetCodenameWithEnvironmentVariable(): void
    {
        $_SERVER['TEST_CODENAME'] = 'TestCodename';
        $driver = new EnvDriver(codenameEnvVariableNames: ['TEST_CODENAME']);

        Assert::same($driver->tryGetCodename(new Family('Test')), 'TestCodename');
    }

    public function testTryGetEditionWithEnvironmentVariable(): void
    {
        $_SERVER['TEST_EDITION'] = 'TestEdition';
        $driver = new EnvDriver(editionEnvVariableNames: ['TEST_EDITION']);

        Assert::same($driver->tryGetEdition(new Family('Test')), 'TestEdition');
    }

    public function testTryGetStandardsWithCustomStandard(): void
    {
        $_SERVER['TEST_STANDARDS'] = 'SUS:posix';
        $driver = new EnvDriver(standardsEnvVariableNames: ['TEST_STANDARDS']);

        $standards = $driver->tryGetStandards(new Family('Test'));

        Assert::array($standards);
        Assert::count($standards, 2);
        Assert::same($standards[0]->name, 'SUS');
        Assert::same($standards[1], Standard::Posix);
    }

    /**
     * Both the Windows (";") and *nix (":") separators are supported.
     */
    public function testTryGetStandardsWithMixedSeparators(): void
    {
        $_SERVER['TEST_STANDARDS'] = 'posix; posix:posix';
        $driver = new EnvDriver(standardsEnvVariableNames: ['TEST_STANDARDS']);

        Assert::same($driver->tryGetStandards(new Family('Test')), [
            Standard::Posix,
            Standard::Posix,
            Standard::Posix,
        ]);
    }

    public function testTryGetStandardsWithWhitespaceOnly(): void
    {
        $_SERVER['TEST_STANDARDS'] = ' ; : ';
        $driver = new EnvDriver(standardsEnvVariableNames: ['TEST_STANDARDS']);

        Assert::null($driver->tryGetStandards(new Family('Test')));
    }

    public function testTryGetStandardsWithNoEnvironmentVariable(): void
    {
        $driver = new EnvDriver(standardsEnvVariableNames: ['NONEXISTENT']);

        Assert::null($driver->tryGetStandards(new Family('Test')));
    }

    public function testConstantsAreDefined(): void
    {
        Assert::same(EnvDriver::DEFAULT_OVERRIDE_ENV_NAME, 'BOSON_OS_NAME');
        Assert::same(EnvDriver::DEFAULT_OVERRIDE_ENV_VERSION, 'BOSON_OS_VERSION');
        Assert::same(EnvDriver::DEFAULT_OVERRIDE_ENV_CODENAME, 'BOSON_OS_CODENAME');
        Assert::same(EnvDriver::DEFAULT_OVERRIDE_ENV_EDITION, 'BOSON_OS_EDITION');
        Assert::same(EnvDriver::DEFAULT_OVERRIDE_ENV_STANDARDS, 'BOSON_OS_STANDARDS');
    }
}
