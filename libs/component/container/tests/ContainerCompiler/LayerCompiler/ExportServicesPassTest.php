<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\ExportServicesPass;
use Boson\Component\Container\Context;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\TestingLayers;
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

    public function testVisibilityDoesNotDependOnTheOrderOfSiblings(): void
    {
        $app = new Layer(new Context('app', contexts: [
            new Context('one', contexts: [new Context('nested')]),
            new Context('two'),
        ]));

        [$one, $nested, $two] = $app->descendants;

        $app->container->register('service', Service::class);

        foreach ([$one, $nested] as $layer) {
            $layer->container->register('holder.' . $layer->name, Holder::class)
                ->setArguments([new Reference('service')])
                ->setPublic(true);
        }

        new LayerCompiler()->compile($app);

        Assert::true($app->container->getDefinition('service')->isPublic());
        Assert::false($two->container->has('service'));
    }
}
