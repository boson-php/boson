<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory;

use Boson\Component\OsInfo\Factory\Driver\EnvDriver;
use Boson\Component\OsInfo\Factory\OperatingSystemFactory;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Family\Factory\GenericFamilyFactory;
use Boson\Component\OsInfo\Standard;
use Testo\Assert;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class OperatingSystemFactoryTest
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

    public function testFamilyIsCreatedByFactory(): void
    {
        $os = new OperatingSystemFactory(new GenericFamilyFactory('Darwin'))
            ->createOperatingSystem();

        Assert::same($os->family, Family::Darwin);
    }

    public function testUnknownInformationIsDefault(): void
    {
        $os = new OperatingSystemFactory(new GenericFamilyFactory('Linux'), unknownName: 'Nothing')
            ->createOperatingSystem();

        Assert::same($os->name, 'Nothing');
        Assert::null($os->version);
        Assert::null($os->codename);
        Assert::null($os->edition);
        Assert::same($os->standards, []);
    }

    /**
     * Each value is provided by the first driver which knows it,
     * the drivers of another kind are skipped.
     */
    public function testFirstKnownValueWins(): void
    {
        $_SERVER['TEST_NAME_1'] = 'First';
        $_SERVER['TEST_NAME_2'] = 'Second';
        $_SERVER['TEST_VERSION_2'] = '2.0';
        $_SERVER['TEST_CODENAME_2'] = 'Codename';
        $_SERVER['TEST_EDITION_2'] = 'Edition';
        $_SERVER['TEST_STANDARDS_2'] = 'posix';

        $os = new OperatingSystemFactory(new GenericFamilyFactory('Linux'), [
            new \stdClass(),
            new EnvDriver(nameEnvVariableNames: ['TEST_NAME_1']),
            new EnvDriver(
                nameEnvVariableNames: ['TEST_NAME_2'],
                versionEnvVariableNames: ['TEST_VERSION_2'],
                codenameEnvVariableNames: ['TEST_CODENAME_2'],
                editionEnvVariableNames: ['TEST_EDITION_2'],
                standardsEnvVariableNames: ['TEST_STANDARDS_2'],
            ),
        ])->createOperatingSystem();

        Assert::same($os->name, 'First');
        Assert::same($os->version, '2.0');
        Assert::same($os->codename, 'Codename');
        Assert::same($os->edition, 'Edition');
        Assert::same($os->standards, [Standard::Posix]);
    }

    /**
     * The keys of the drivers (like the keys of a generator)
     * do not affect the drivers and their order.
     */
    public function testDriverKeysAreIgnored(): void
    {
        $_SERVER['TEST_NAME_1'] = 'First';
        $_SERVER['TEST_NAME_2'] = 'Second';

        $drivers = (static function (): \Generator {
            yield 'driver' => new EnvDriver(nameEnvVariableNames: ['TEST_NAME_1']);
            yield 'driver' => new EnvDriver(nameEnvVariableNames: ['TEST_NAME_2']);
        })();

        $os = new OperatingSystemFactory(new GenericFamilyFactory('Linux'), $drivers)
            ->createOperatingSystem();

        Assert::same($os->name, 'First');
    }
}
