<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerLoader;

use Boson\Component\Container\ContainerCompiler\LayerLoader\LayerFileLoaderFactory;
use Boson\Component\Container\Tests\Stub\DevService;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\ServiceDecorator;
use Boson\Component\Container\Tests\Stub\ServiceInterface;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
#[Covers(LayerFileLoaderFactory::class)]
final class LayerFileLoaderFactoryTest
{
    public static function getEqualFiles(): iterable
    {
        yield 'yaml' => ['services.yaml', <<<'YAML'
            parameters: { name: root }
            services: { a: { class: stdClass } }
            layer@window:
                parameters: { name: window }
                services: { b: { class: stdClass } }
            layer@webview:
                services: { c: { class: stdClass } }
            YAML];

        yield 'php array' => ['services.php', <<<'PHP'
            <?php
            return [
                'parameters' => ['name' => 'root'],
                'services' => ['a' => ['class' => 'stdClass']],
                'layer@window' => [
                    'parameters' => ['name' => 'window'],
                    'services' => ['b' => ['class' => 'stdClass']],
                ],
                'layer@webview' => ['services' => ['c' => ['class' => 'stdClass']]],
            ];
            PHP];

        yield 'php function' => ['services.php', <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
            return static function (ContainerConfigurator $container, string $layer): void {
                if ($layer !== 'webview') {
                    $container->parameters()->set('name', $layer);
                }
                $id = ['root' => 'a', 'window' => 'b', 'webview' => 'c'][$layer];
                $container->services()->set($id, 'stdClass');
            };
            PHP];
    }

    #[DataProvider('getEqualFiles')]
    public function testEachLayerReceivesItsOwnPart(string $name, string $content): void
    {
        $containers = new TestingConfig([$name => $content])->load();

        Assert::same(TestingConfig::getServiceIds($containers['root']), ['a']);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['b']);
        Assert::same(TestingConfig::getServiceIds($containers['webview']), ['c']);
        Assert::same($containers['root']->getParameter('name'), 'root');
        Assert::same($containers['window']->getParameter('name'), 'window');
        Assert::false($containers['webview']->hasParameter('name'));
    }

    public function testFormatsImportEachOther(): void
    {
        $containers = new TestingConfig([
            'services.yaml' => 'imports: [nested.php]',
            'nested.php' => '<?php return ["imports" => ["last.yaml"], "layer@window" => ["imports" => ["window.php"]]];',
            'last.yaml' => 'layer@webview: { services: { c: { class: stdClass } } }',
            'window.php' => '<?php return static function (Symfony\Component\DependencyInjection\ContainerBuilder $b)'
                . ' { $b->register("b"); };',
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['root']), []);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['b']);
        Assert::same(TestingConfig::getServiceIds($containers['webview']), ['c']);
    }

    public function testLayerPrefixIsConfigurable(): void
    {
        $config = new TestingConfig(['services.yaml' => 'layer:window: { services: { a: { class: stdClass } } }']);
        $container = new ContainerBuilder();

        new LayerFileLoaderFactory(layerPrefix: 'layer:')
            ->createLoader($config->root, 'window', $container)
            ->load($config->directory . '/services.yaml');

        Assert::true($container->hasDefinition('a'));
    }

    #[DataSet(['yaml', 'services: { a: { class: stdClass } }'])]
    #[DataSet(['php', '<?php return ["services" => ["a" => ["class" => "stdClass"]]];'])]
    public function testFilesAreFoundByLocator(string $extension, string $content): void
    {
        $config = new TestingConfig(['services.' . $extension => $content]);
        $container = new ContainerBuilder();

        new LayerFileLoaderFactory(locator: new FileLocator($config->directory))
            ->createLoader($config->root, 'root', $container)
            ->load('services.' . $extension);

        Assert::true($container->hasDefinition('a'));
    }

    #[DataSet(['dev', true])]
    #[DataSet(['prod', false])]
    public function testClassIsLimitedByEnvironment(string $environment, bool $isLoaded): void
    {
        $resource = \dirname(__DIR__, 2) . '/Stub/{DevService}.php';
        $containers = new TestingConfig([
            'services.yaml' => <<<YAML
                services:
                    _defaults: { autoconfigure: true }
                    Boson\Component\Container\Tests\Stub\: { resource: '$resource' }
                YAML,
        ])->load($environment);

        Assert::same(!$containers['root']->getDefinition(DevService::class)->hasTag('container.excluded'), $isLoaded);
    }

    #[DataSet(['resource.yaml'])]
    #[DataSet(['resource.php'])]
    public function testResourceIsRelativeToTheFile(string $name): void
    {
        $config = new TestingConfig(['services.yaml' => '']);
        $container = new ContainerBuilder();

        new LayerFileLoaderFactory()
            ->createLoader($config->root, 'window', $container)
            ->load(\dirname(__DIR__, 2) . '/Fixture/' . $name);

        Assert::false($container->getDefinition(Holder::class)->hasTag('container.excluded'));
        Assert::true($container->getDefinition(ServiceDecorator::class)->hasTag('container.excluded'));
        // The alias is created for the only implementation of the interface
        Assert::same((string) $container->getAlias(ServiceInterface::class), Service::class);
    }
}
