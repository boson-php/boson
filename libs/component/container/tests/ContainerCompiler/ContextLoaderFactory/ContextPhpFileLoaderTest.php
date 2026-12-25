<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\ContextLoaderFactory;

use Boson\Component\Container\ContainerCompiler\ContextLoaderFactory\ContextPhpFileLoader;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\ServiceInterface;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Symfony\Component\Config\Exception\FileLoaderImportCircularReferenceException;
use Symfony\Component\Config\Exception\LoaderLoadException;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(ContextPhpFileLoader::class)]
final class ContextPhpFileLoaderTest
{
    public function testImportInCodeOfFileIsDividedBetweenContexts(): void
    {
        $containers = new TestingConfig([
            'services.php' => '<?php $loader->import("nested.yaml");',
            'nested.yaml' => <<<'YAML'
                services: { a: { class: stdClass } }
                ctx@window: { services: { b: { class: stdClass } } }
                YAML,
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['app']), ['a']);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['b']);
    }

    public function testArrayWithServiceObjects(): void
    {
        $containers = new TestingConfig(['services.php' => <<<'PHP'
            <?php
            namespace Symfony\Component\DependencyInjection\Loader\Configurator;
            return App::config(['ctx@window' => ['services' => [
                'a' => ['class' => 'ArrayObject', 'arguments' => [inline_service('stdClass')]],
            ]]]);
            PHP])->load();

        Assert::same($containers['window']->getDefinition('a')->getArgument(0)->getClass(), 'stdClass');
    }

    public function testAnonymousServicesOfFunctionDoNotReplaceEachOther(): void
    {
        $containers = new TestingConfig(['services.php' => <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
            return static function (ContainerConfigurator $container, string $context): void {
                $container->services()->set(null, 'stdClass');
            };
            PHP])->load();

        Assert::same(\array_intersect(TestingConfig::getServiceIds($containers['app']), TestingConfig::getServiceIds($containers['window'])), []);
    }

    public static function getConditions(): iterable
    {
        yield 'when' => ['#[When("prod")] #[When("dev")]', ['a']];
        yield 'another when' => ['#[When("prod")]', []];
        yield 'when not' => ['#[WhenNot("dev")]', []];
        yield 'another when not' => ['#[WhenNot("prod")]', ['a']];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('getConditions')]
    public function testFunctionIsLimitedByEnvironment(string $attributes, array $expected): void
    {
        $containers = new TestingConfig(['services.php' => <<<PHP
            <?php
            use Symfony\Component\DependencyInjection\Attribute\When;
            use Symfony\Component\DependencyInjection\Attribute\WhenNot;
            use Symfony\Component\DependencyInjection\ContainerBuilder;
            return $attributes static function (ContainerBuilder \$container): void {
                \$container->register('a');
            };
            PHP])->load('dev');

        Assert::same(TestingConfig::getServiceIds($containers['app']), $expected);
    }

    public function testFunctionWithContradictoryConditions(): never
    {
        Expect::exception(LogicException::class);

        new TestingConfig(['services.php' => <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\Attribute\When;
            use Symfony\Component\DependencyInjection\Attribute\WhenNot;
            return #[When('dev')] #[WhenNot('prod')] static function (): void {};
            PHP])->load('dev');
    }

    public function testArgumentIsRecognizedByTypeAndName(): void
    {
        $containers = new TestingConfig(['services.php' => <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\ContainerBuilder;
            return static function (?ContainerBuilder $context, ?string $env): void {
                $context->register($env);
            };
            PHP])->load('dev');

        Assert::same(TestingConfig::getServiceIds($containers['app']), ['dev']);
        Assert::same(TestingConfig::getServiceIds($containers['window']), []);
    }

    public function testAliasOfClassRegisteredByLoader(): void
    {
        $container = new TestingConfig(['services.php' => $this->createFileWithLoader()])->load()['app'];

        // The alias is created for the only implementation of the interface
        Assert::same((string) $container->getAlias(ServiceInterface::class), Service::class);
    }

    public function testInstanceofDoesNotAffectImportedFile(): void
    {
        $container = new TestingConfig([
            'services.php' => <<<'PHP'
                <?php
                use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
                return static function (ContainerConfigurator $container): void {
                    $services = $container->services();
                    $services->instanceof('ArrayObject')->tag('outer');
                    $container->import('nested.php');
                    $services->set('a', 'ArrayObject');
                };
                PHP,
            'nested.php' => $this->createFileWithLoader(),
        ])->load()['app'];

        Assert::same(\array_keys($container->getDefinition('a')->getInstanceofConditionals()), ['ArrayObject']);
        Assert::same($container->getDefinition(Service::class)->getInstanceofConditionals(), []);
    }

    public function testContextOfFileImportedByFunctionIsNotLost(): never
    {
        Expect::exception(LoaderLoadException::class)
            ->withMessageContaining('"ctx@window"');

        new TestingConfig([
            'services.php' => <<<'PHP'
                <?php
                use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
                return static function (ContainerConfigurator $container): void {
                    $container->import('nested.yaml');
                };
                PHP,
            'nested.yaml' => 'ctx@window: { services: { a: { class: stdClass } } }',
        ])->load();
    }

    public function testCircularImport(): never
    {
        Expect::exception(FileLoaderImportCircularReferenceException::class);

        new TestingConfig(['services.php' => <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
            return static function (ContainerConfigurator $container, string $context): void {
                if ($context === 'window') {
                    $container->import('services.php');
                }
            };
            PHP])->load();
    }

    private function createFileWithLoader(): string
    {
        $resource = \var_export(\dirname(__DIR__, 2) . '/Stub/{Service,ServiceInterface}.php', true);

        return <<<PHP
            <?php
            use Symfony\Component\DependencyInjection\Definition;
            \$loader->registerClasses(new Definition(), 'Boson\Component\Container\Tests\Stub\\\\', $resource);
            PHP;
    }
}
