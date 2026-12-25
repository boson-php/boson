<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerLoader;

use Boson\Component\Container\ContainerCompiler\LayerLoader\LayerPhpFileLoader;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\ServiceInterface;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Symfony\Component\Config\Exception\FileLoaderImportCircularReferenceException;
use Symfony\Component\Config\Exception\LoaderLoadException;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(LayerPhpFileLoader::class)]
final class LayerPhpFileLoaderTest
{
    public function testImportInCodeOfFileIsDividedBetweenLayers(): void
    {
        $containers = new TestingConfig([
            'services.php' => '<?php $loader->import("nested.yaml");',
            'nested.yaml' => <<<'YAML'
                services: { a: { class: stdClass } }
                layer@window: { services: { b: { class: stdClass } } }
                YAML,
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['root']), ['a']);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['b']);
    }

    public function testArrayWithServiceObjects(): void
    {
        $containers = new TestingConfig(['services.php' => <<<'PHP'
            <?php
            namespace Symfony\Component\DependencyInjection\Loader\Configurator;
            return App::config(['layer@window' => ['services' => [
                'a' => ['class' => 'ArrayObject', 'arguments' => [inline_service('stdClass')]],
            ]]]);
            PHP])->load();

        Assert::same($containers['window']->getDefinition('a')->getArgument(0)->getClass(), 'stdClass');
    }

    public function testServiceObjectIsNotAllowedInParameters(): never
    {
        Expect::exception(InvalidArgumentException::class);

        new TestingConfig(['services.php' => <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\Reference;
            return ['parameters' => ['a' => new Reference('b')]];
            PHP])->load();
    }

    public function testDefaultsAddedBySymfonyAreInheritedByLayer(): void
    {
        $containers = new TestingConfig(['services.php' => <<<'PHP'
            <?php
            return Symfony\Component\DependencyInjection\Loader\Configurator\App::config([
                'services' => [],
                'layer@window' => ['services' => ['a' => ['class' => 'stdClass']]],
            ]);
            PHP])->load();

        Assert::true($containers['window']->getDefinition('a')->isAutowired());
    }

    public function testAnonymousServicesOfFunctionDoNotReplaceEachOther(): void
    {
        $containers = new TestingConfig(['services.php' => <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
            return static function (ContainerConfigurator $container, string $layer): void {
                $container->services()->set(null, 'stdClass');
            };
            PHP])->load();

        Assert::same(\array_intersect(TestingConfig::getServiceIds($containers['root']), TestingConfig::getServiceIds($containers['window'])), []);
    }

    public function testFunctionReceivesEnvironmentAndLoader(): void
    {
        $config = new TestingConfig(['services.php' => <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\Attribute\When;
            use Symfony\Component\DependencyInjection\ContainerBuilder;
            use Symfony\Component\DependencyInjection\Loader\FileLoader;
            use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
            return #[When('dev')] static function (
                ContainerBuilder $container,
                FileLoader $loader,
                PhpFileLoader $php,
                string $env,
            ): void {
                $container->register($env);
            };
            PHP]);

        Assert::same(TestingConfig::getServiceIds($config->load('dev')['root']), ['dev']);
        Assert::same(TestingConfig::getServiceIds($config->load('prod')['root']), []);
    }

    public function testFunctionWithoutLayerBelongsToRoot(): void
    {
        $containers = new TestingConfig(['services.php' => <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\ContainerBuilder;
            return static function (ContainerBuilder $container): void {
                $container->register('a');
            };
            PHP])->load();

        Assert::same(TestingConfig::getServiceIds($containers['root']), ['a']);
        Assert::same(TestingConfig::getServiceIds($containers['window']), []);
    }

    public function testEnvironmentIsAvailableInFileAndConfigurator(): void
    {
        $container = new TestingConfig(['services.php' => <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
            return static function (ContainerConfigurator $configurator) use ($env): void {
                $configurator->parameters()->set('file', $env)->set('configurator', $configurator->env());
            };
            PHP])->load('dev')['root'];

        Assert::same($container->getParameterBag()->all(), ['file' => 'dev', 'configurator' => 'dev']);
    }

    public function testAliasOfClassRegisteredByLoader(): void
    {
        $container = new TestingConfig(['services.php' => $this->createFileWithLoader()])->load()['root'];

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
        ])->load()['root'];

        Assert::same(\array_keys($container->getDefinition('a')->getInstanceofConditionals()), ['ArrayObject']);
        Assert::same($container->getDefinition(Service::class)->getInstanceofConditionals(), []);
    }

    public function testLayerSectionIsNotAllowedInFileImportedByFunction(): never
    {
        Expect::exception(LoaderLoadException::class)
            ->withMessageContaining('"layer@window"');

        new TestingConfig([
            'services.php' => <<<'PHP'
                <?php
                use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
                return static function (ContainerConfigurator $container): void {
                    $container->import('nested.yaml');
                };
                PHP,
            'nested.yaml' => 'layer@window: { services: { a: { class: stdClass } } }',
        ])->load();
    }

    public function testCircularImport(): never
    {
        Expect::exception(FileLoaderImportCircularReferenceException::class);

        new TestingConfig(['services.php' => <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
            return static function (ContainerConfigurator $container, string $layer): void {
                if ($layer === 'window') {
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
