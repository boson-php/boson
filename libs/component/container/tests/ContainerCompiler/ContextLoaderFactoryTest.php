<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\ContextLoaderFactory;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\ServiceDecorator;
use Boson\Component\Container\Tests\Stub\ServiceInterface;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
#[Covers(ContextLoaderFactory::class)]
final class ContextLoaderFactoryTest
{
    public static function getEqualFiles(): iterable
    {
        yield 'yaml' => ['services.yaml', <<<'YAML'
            parameters: { name: app }
            services: { a: { class: stdClass } }
            ctx@window:
                parameters: { name: window }
                services: { b: { class: stdClass } }
            ctx@webview:
                services: { c: { class: stdClass } }
            YAML];

        yield 'php array' => ['services.php', <<<'PHP'
            <?php
            return [
                'parameters' => ['name' => 'app'],
                'services' => ['a' => ['class' => 'stdClass']],
                'ctx@window' => [
                    'parameters' => ['name' => 'window'],
                    'services' => ['b' => ['class' => 'stdClass']],
                ],
                'ctx@webview' => ['services' => ['c' => ['class' => 'stdClass']]],
            ];
            PHP];

        yield 'php function' => ['services.php', <<<'PHP'
            <?php
            use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
            return static function (ContainerConfigurator $container, string $context): void {
                if ($context !== 'webview') {
                    $container->parameters()->set('name', $context);
                }
                $id = ['app' => 'a', 'window' => 'b', 'webview' => 'c'][$context];
                $container->services()->set($id, 'stdClass');
            };
            PHP];
    }

    #[DataProvider('getEqualFiles')]
    public function testEachContextReceivesItsOwnPart(string $name, string $content): void
    {
        $containers = new TestingConfig([$name => $content])->load();

        Assert::same(TestingConfig::getServiceIds($containers['app']), ['a']);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['b']);
        Assert::same(TestingConfig::getServiceIds($containers['webview']), ['c']);
        Assert::same($containers['app']->getParameter('name'), 'app');
        Assert::same($containers['window']->getParameter('name'), 'window');
        Assert::false($containers['webview']->hasParameter('name'));
    }

    public function testFormatsImportEachOther(): void
    {
        $containers = new TestingConfig([
            'services.yaml' => 'imports: [nested.php]',
            'nested.php' => '<?php return ["imports" => ["last.yaml"], "ctx@window" => ["imports" => ["window.php"]]];',
            'last.yaml' => 'ctx@webview: { services: { c: { class: stdClass } } }',
            'window.php' => '<?php return static function (Symfony\Component\DependencyInjection\ContainerBuilder $b)'
                . ' { $b->register("b"); };',
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['app']), []);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['b']);
        Assert::same(TestingConfig::getServiceIds($containers['webview']), ['c']);
    }

    public static function getImports(): iterable
    {
        yield 'file' => ['nested/services.yaml'];
        yield 'glob' => ['nested/*.yaml'];
        yield 'directory' => ['nested/'];
    }

    #[DataProvider('getImports')]
    public function testCommonImportIsDividedBetweenContexts(string $resource): void
    {
        $containers = new TestingConfig([
            'services.yaml' => "imports: ['$resource']",
            'nested/services.yaml' => <<<'YAML'
                services: { a: { class: stdClass } }
                ctx@window:
                    services: { b: { class: stdClass } }
                YAML,
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['app']), ['a']);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['b']);
        Assert::same(TestingConfig::getServiceIds($containers['webview']), []);
    }

    public function testImportOfContextBelongsToItEntirely(): void
    {
        $containers = new TestingConfig([
            'services.yaml' => 'ctx@window: { imports: [nested.yaml] }',
            'nested.yaml' => 'services: { a: { class: stdClass } }',
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['app']), []);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['a']);
    }

    public function testCommonImportAfterSectionOfContext(): void
    {
        $containers = new TestingConfig([
            'services.yaml' => 'when@dev: { ctx@window: ~, when@dev: { imports: [nested.yaml] } }',
            'nested.yaml' => 'ctx@window: { services: { a: { class: stdClass } } }',
        ])->load('dev');

        Assert::same(TestingConfig::getServiceIds($containers['window']), ['a']);
    }

    #[DataSet(['resource.yaml'])]
    #[DataSet(['resource.php'])]
    public function testResourceIsRelativeToTheFile(string $name): void
    {
        $config = new TestingConfig(['services.yaml' => '']);
        $container = new ContainerBuilder();

        new ContextLoaderFactory($config->context)
            ->createLoader('window', $container)
            ->load(__DIR__ . '/../Fixture/' . $name);

        Assert::false($container->getDefinition(Holder::class)->hasTag('container.excluded'));
        Assert::true($container->getDefinition(ServiceDecorator::class)->hasTag('container.excluded'));
        // The alias is created for the only implementation of the interface
        Assert::same((string) $container->getAlias(ServiceInterface::class), Service::class);
    }

    #[DataSet(['services.yaml', 'services: ~'])]
    #[DataSet(['services.php', '<?php return [];'])]
    public function testFileWithoutOwnPartIsTracked(string $name, string $content): void
    {
        $containers = new TestingConfig([$name => $content])->load();

        Assert::count($containers['webview']->getResources(), 1);
    }
}
