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
    private EnvDriver $driver;

    private array $originalServer;

    #[BeforeTest]
    protected function setUpEnvDriver(): void
    {
        $this->driver = new EnvDriver();
    }

    #[BeforeTest]
    protected function setUpEnvVariables(): void
    {
        $this->originalServer = $_SERVER;
    }

    #[AfterTest]
    protected function rollbackEnvVariables(): void
    {
        $_SERVER = $this->originalServer;
    }

    public function testConstructorWithDefaultParameters(): void
    {
        $driver = new EnvDriver();

        Assert::instanceOf($driver, EnvDriver::class);
    }

    public function testConstructorWithCustomParameters(): void
    {
        $driver = new EnvDriver(
            nameEnvVariableNames: ['CUSTOM_NAME'],
            versionEnvVariableNames: ['CUSTOM_VERSION'],
            codenameEnvVariableNames: ['CUSTOM_CODENAME'],
            editionEnvVariableNames: ['CUSTOM_EDITION'],
            standardsEnvVariableNames: ['CUSTOM_STANDARDS'],
        );

        Assert::instanceOf($driver, EnvDriver::class);
    }

    public function testCreateForOverrideEnvVariables(): void
    {
        $driver = EnvDriver::createForOverrideEnvVariables();

        Assert::instanceOf($driver, EnvDriver::class);
    }

    public function testTryGetNameWithEnvironmentVariable(): void
    {
        $_SERVER['TEST_NAME'] = 'TestOS';
        $driver = new EnvDriver(nameEnvVariableNames: ['TEST_NAME']);
        $family = new Family('test');

        $name = $driver->tryGetName($family);

        Assert::same($name, 'TestOS');
    }

    public function testTryGetNameWithMultipleEnvironmentVariables(): void
    {
        $_SERVER['TEST_NAME1'] = '';
        $_SERVER['TEST_NAME2'] = 'TestOS';
        $driver = new EnvDriver(nameEnvVariableNames: ['TEST_NAME1', 'TEST_NAME2']);
        $family = new Family('test');

        $name = $driver->tryGetName($family);

        Assert::same($name, 'TestOS');
    }

    public function testTryGetNameWithNoEnvironmentVariable(): void
    {
        $driver = new EnvDriver(nameEnvVariableNames: ['NONEXISTENT']);
        $family = new Family('test');

        $name = $driver->tryGetName($family);

        Assert::null($name);
    }

    public function testTryGetVersionWithEnvironmentVariable(): void
    {
        $_SERVER['TEST_VERSION'] = '1.0.0';
        $driver = new EnvDriver(versionEnvVariableNames: ['TEST_VERSION']);
        $family = new Family('test');

        $version = $driver->tryGetVersion($family);

        Assert::same($version, '1.0.0');
    }

    public function testTryGetVersionWithNoEnvironmentVariable(): void
    {
        $driver = new EnvDriver(versionEnvVariableNames: ['NONEXISTENT']);
        $family = new Family('test');

        $version = $driver->tryGetVersion($family);

        Assert::null($version);
    }

    public function testTryGetCodenameWithEnvironmentVariable(): void
    {
        $_SERVER['TEST_CODENAME'] = 'TestCodename';
        $driver = new EnvDriver(codenameEnvVariableNames: ['TEST_CODENAME']);
        $family = new Family('test');

        $codename = $driver->tryGetCodename($family);

        Assert::same($codename, 'TestCodename');
    }

    public function testTryGetCodenameWithNoEnvironmentVariable(): void
    {
        $driver = new EnvDriver(codenameEnvVariableNames: ['NONEXISTENT']);
        $family = new Family('test');

        $codename = $driver->tryGetCodename($family);

        Assert::null($codename);
    }

    public function testTryGetEditionWithEnvironmentVariable(): void
    {
        $_SERVER['TEST_EDITION'] = 'TestEdition';
        $driver = new EnvDriver(editionEnvVariableNames: ['TEST_EDITION']);
        $family = new Family('test');

        $edition = $driver->tryGetEdition($family);

        Assert::same($edition, 'TestEdition');
    }

    public function testTryGetEditionWithNoEnvironmentVariable(): void
    {
        $driver = new EnvDriver(editionEnvVariableNames: ['NONEXISTENT']);
        $family = new Family('test');

        $edition = $driver->tryGetEdition($family);

        Assert::null($edition);
    }

    public function testTryGetStandardsWithValidStandard(): void
    {
        $_SERVER['TEST_STANDARDS'] = 'posix';
        $driver = new EnvDriver(standardsEnvVariableNames: ['TEST_STANDARDS']);
        $family = new Family('test');

        $standards = $driver->tryGetStandards($family);

        Assert::array($standards);
        Assert::count($standards, 1);
        Assert::contains($standards, Standard::Posix);
    }

    public function testTryGetStandardsWithInvalidStandard(): void
    {
        $_SERVER['TEST_STANDARDS'] = 'invalid';
        $driver = new EnvDriver(standardsEnvVariableNames: ['TEST_STANDARDS']);
        $family = new Family('test');

        $standards = $driver->tryGetStandards($family);

        Assert::null($standards);
    }

    public function testTryGetStandardsWithMultipleStandards(): void
    {
        $_SERVER['TEST_STANDARDS'] = 'posix;posix';
        $driver = new EnvDriver(standardsEnvVariableNames: ['TEST_STANDARDS']);
        $family = new Family('test');

        $standards = $driver->tryGetStandards($family);

        Assert::array($standards);
        Assert::count($standards, 2);
        Assert::contains($standards, Standard::Posix);
    }

    public function testTryGetStandardsWithUnixSeparator(): void
    {
        $_SERVER['TEST_STANDARDS'] = 'posix:posix';
        $driver = new EnvDriver(standardsEnvVariableNames: ['TEST_STANDARDS']);
        $family = new Family('test');

        $standards = $driver->tryGetStandards($family);

        Assert::array($standards);
        Assert::count($standards, 2);
        Assert::contains($standards, Standard::Posix);
    }

    public function testTryGetStandardsWithMixedSeparators(): void
    {
        $_SERVER['TEST_STANDARDS'] = 'posix;posix:posix';
        $driver = new EnvDriver(standardsEnvVariableNames: ['TEST_STANDARDS']);
        $family = new Family('test');

        $standards = $driver->tryGetStandards($family);

        Assert::array($standards);
        Assert::count($standards, 3);
        Assert::contains($standards, Standard::Posix);
    }

    public function testTryGetStandardsWithEmptyString(): void
    {
        $_SERVER['TEST_STANDARDS'] = '';
        $driver = new EnvDriver(standardsEnvVariableNames: ['TEST_STANDARDS']);
        $family = new Family('test');

        $standards = $driver->tryGetStandards($family);

        Assert::null($standards);
    }

    public function testTryGetStandardsWithWhitespaceOnly(): void
    {
        $_SERVER['TEST_STANDARDS'] = '   ';
        $driver = new EnvDriver(standardsEnvVariableNames: ['TEST_STANDARDS']);
        $family = new Family('test');

        $standards = $driver->tryGetStandards($family);

        Assert::null($standards);
    }

    public function testTryGetStandardsWithNoEnvironmentVariable(): void
    {
        $driver = new EnvDriver(standardsEnvVariableNames: ['NONEXISTENT']);
        $family = new Family('test');

        $standards = $driver->tryGetStandards($family);

        Assert::null($standards);
    }

    public function testTryGetStandardsFromEnvironmentAsString(): void
    {
        $_SERVER['TEST_STANDARDS'] = 'posix';
        $driver = new EnvDriver(standardsEnvVariableNames: ['TEST_STANDARDS']);

        $standardsString = $driver->tryGetStandardsFromEnvironmentAsString();

        Assert::same($standardsString, 'posix');
    }

    public function testTryGetStandardsFromEnvironmentAsStringWithNoVariable(): void
    {
        $driver = new EnvDriver(standardsEnvVariableNames: ['NONEXISTENT']);

        $standardsString = $driver->tryGetStandardsFromEnvironmentAsString();

        Assert::null($standardsString);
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
