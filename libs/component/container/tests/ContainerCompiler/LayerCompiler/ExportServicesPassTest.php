<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\ExportServicesPass;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\Layer;
use Boson\Component\Container\Context;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\HolderFactory;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\ExpressionLanguage\Expression;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(ExportServicesPass::class)]
final class ExportServicesPassTest
{
    public function testServiceUsedByGrandchildOnlyIsExported(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', Service::class);
        $layers->webview->register('holder', Holder::class)
            ->setArguments([new Reference('service')])
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $webview = $layers->createWebView($app, $layers->createWindow($app));

        Assert::same($webview->get('holder')->value, $app->get('service'));
        Assert::false($layers->window->has('service'));
    }

    public function testServiceUsedInMethodCallAndPropertyIsExported(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('a', Service::class);
        $layers->app->register('b', Service::class);
        $layers->window->register('call', Holder::class)
            ->addMethodCall('set', [new Reference('a')])
            ->setPublic(true);
        $layers->window->register('property', Holder::class)
            ->setProperty('value', new Reference('b'))
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $window = $layers->createWindow($app);

        Assert::same($window->get('call')->value, $app->get('a'));
        Assert::same($window->get('property')->value, $app->get('b'));
    }

    public function testServicesUsedByFactoryAndConfiguratorAreExported(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('factory', HolderFactory::class);
        $layers->app->register('configurator', HolderFactory::class);
        $layers->window->register('created', Holder::class)
            ->setFactory([new Reference('factory'), 'create'])
            ->setPublic(true);
        $layers->window->register('configured', Holder::class)
            ->setConfigurator([new Reference('configurator'), 'configure'])
            ->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow($layers->createApp());

        Assert::same($window->get('created')->value, 'created');
        Assert::same($window->get('configured')->value, 'configured');
    }

    public function testServiceUsedByGrandchildInExpressionOnlyIsExported(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', Service::class);
        $layers->webview->register('holder', Holder::class)
            ->setArguments([new Expression('service("service")')])
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $webview = $layers->createWebView($app, $layers->createWindow($app));

        Assert::same($webview->get('holder')->value, $app->get('service'));
    }

    public function testExpressionInsideInlinedService(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', Service::class);
        $layers->window->register('inner', Holder::class)
            ->addMethodCall('set', [new Expression('service("service").name')]);
        $layers->window->register('outer', Holder::class)
            ->setArguments([new Reference('inner')])
            ->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow($layers->createApp());

        Assert::same($window->get('outer')->value->value, 'service');
    }

    public function testExpressionAsFactory(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('factory', HolderFactory::class);
        $layers->window->register('holder', Holder::class)
            ->setFactory('@=service("factory").create()')
            ->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow($layers->createApp());

        Assert::same($window->get('holder')->value, 'created');
    }

    public function testVisibilityDoesNotDependOnTheOrderOfSiblings(): void
    {
        $context = new Context('app', contexts: [
            new Context('one', contexts: [new Context('nested')]),
            new Context('two'),
        ]);

        $containers = [
            'app' => new ContainerBuilder(),
            'one' => new ContainerBuilder(),
            'nested' => new ContainerBuilder(),
            'two' => new ContainerBuilder(),
        ];

        $containers['app']->register('service', Service::class);

        foreach (['one', 'nested'] as $name) {
            $containers[$name]->register('holder.' . $name, Holder::class)
                ->setArguments([new Reference('service')])
                ->setPublic(true);
        }

        new LayerCompiler()->compile(new Layer($context, $containers));

        Assert::true($containers['app']->getDefinition('service')->isPublic());
        Assert::false($containers['two']->has('service'));
    }
}
