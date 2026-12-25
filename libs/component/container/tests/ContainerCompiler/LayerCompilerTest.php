<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\Page;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Boson\Component\Container\Tests\Stub\Title;
use Boson\Component\Container\Tests\Stub\Window;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\DependencyInjection\Reference;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(LayerCompiler::class)]
final class LayerCompilerTest
{
    public function testAncestorServiceIsTheSameInAllLayers(): void
    {
        $layers = TestingLayers::createWithPage();
        $layers->app->getDefinition(Service::class)->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $window = $layers->createWindow($app);
        $webview = $layers->createWebView($app, $window);

        $service = $app->get(Service::class);

        Assert::same($window->get(Title::class)->service, $service);
        Assert::same($webview->get(Page::class)->service, $service);
        Assert::same($window->get(Service::class), $service);
        Assert::same($webview->get(Service::class), $service);
    }

    public function testLayerServiceIsTheSameInsideTheLayerInstanceOnly(): void
    {
        $layers = TestingLayers::createWithPage()->compile();

        $app = $layers->createApp();
        $window1 = $layers->createWindow($app);
        $window2 = $layers->createWindow($app);
        $webview1 = $layers->createWebView($app, $window1);
        $webview2 = $layers->createWebView($app, $window1);

        $title = $window1->get(Title::class);

        Assert::same($webview1->get(Page::class)->title, $title);
        Assert::same($webview2->get(Page::class)->title, $title);
        Assert::notSame($webview1->get(Page::class), $webview2->get(Page::class));
        Assert::notSame($window2->get(Title::class), $title);
    }

    public function testExternalServiceIsVisibleInDescendants(): void
    {
        $layers = TestingLayers::createWithPage()->compile();

        // The object cannot be created by the container itself
        Assert::true($layers->window->getDefinition(Window::class)->isSynthetic());

        $app = $layers->createApp();
        $window = $layers->createWindow($app);
        $webview = $layers->createWebView($app, $window);

        Assert::same($webview->get(Page::class)->window, $window->get(Window::class));
    }

    public function testUnusedPrivateServiceIsRemoved(): void
    {
        $layers = TestingLayers::createWithPage();
        $layers->app->register('unused', Holder::class);
        $layers->compile();

        Assert::false($layers->app->has('unused'));
        Assert::false($layers->window->has('unused'));
    }

    public function testNonSharedAncestorServiceStaysNonShared(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', Service::class)
            ->setShared(false)
            ->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow($layers->createApp());

        Assert::notSame($window->get('service'), $window->get('service'));
    }

    public function testLazyServices(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('lazy.app', Service::class)->setLazy(true);
        $layers->window->register('lazy.window', Service::class)->setLazy(true);
        $layers->window->register('holder', Holder::class)
            ->setArguments([[new Reference('lazy.app'), new Reference('lazy.window')]])
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        [$fromApp, $fromWindow] = $layers->createWindow($app)->get('holder')->value;

        Assert::same($fromApp, $app->get('lazy.app'));
        Assert::same($fromApp->name, 'service');
        Assert::same($fromWindow->name, 'service');
    }

    public function testLateCompilerPassOfAncestorIsAppliedBeforeDescendants(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('holder', Holder::class)->setPublic(true);
        $layers->app->addCompilerPass(new class implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                $container->register('late', Service::class);
            }
        }, PassConfig::TYPE_BEFORE_REMOVING, -1000);
        $layers->window->register('window.holder', Holder::class)
            ->setArguments([new Reference('late')])
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();

        Assert::same($layers->createWindow($app)->get('window.holder')->value, $app->get('late'));
    }

    public function testServiceDependsOnDescendant(): never
    {
        Expect::exception(ServiceNotFoundException::class);

        $layers = new TestingLayers();
        $layers->app->register('consumer', Holder::class)
            ->setArguments([new Reference('dependency')])
            ->setPublic(true);
        $layers->window->register('dependency', Service::class);
        $layers->compile();
    }
}
