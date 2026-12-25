<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerDeclaration;
use Boson\Component\Container\Exception\UnavailableServiceException;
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
        $layers->root->getDefinition(Service::class)->setPublic(true);
        $layers->compile();

        $root = $layers->factory->root;
        $window = $layers->createWindow();
        $webview = $layers->createWebView($window);

        $service = $root->get(Service::class);

        Assert::same($window->get(Title::class)->service, $service);
        Assert::same($webview->get(Page::class)->service, $service);
        Assert::same($window->get(Service::class), $service);
        Assert::same($webview->get(Service::class), $service);
    }

    public function testLayerServiceIsTheSameInsideTheLayerInstanceOnly(): void
    {
        $layers = TestingLayers::createWithPage()->compile();

        $root = $layers->factory->root;
        $window1 = $layers->createWindow();
        $window2 = $layers->createWindow();
        $webview1 = $layers->createWebView($window1);
        $webview2 = $layers->createWebView($window1);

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

        $root = $layers->factory->root;
        $window = $layers->createWindow();
        $webview = $layers->createWebView($window);

        Assert::same($webview->get(Page::class)->window, $window->get(Window::class));
    }

    public function testUnusedPrivateServiceIsRemoved(): void
    {
        $layers = TestingLayers::createWithPage();
        $layers->root->register('unused', Holder::class);
        $layers->compile();

        Assert::false($layers->root->has('unused'));
        Assert::false($layers->window->has('unused'));
    }

    public function testNonSharedAncestorServiceStaysNonShared(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', Service::class)
            ->setShared(false)
            ->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow();

        Assert::notSame($window->get('service'), $window->get('service'));
    }

    public function testLazyServices(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('lazy.root', \ArrayObject::class)->setLazy(true);
        $layers->window->register('lazy.window', \ArrayObject::class)->setLazy(true);
        $layers->window->register('holder', Holder::class)
            ->setArguments([[new Reference('lazy.root'), new Reference('lazy.window')]])
            ->setPublic(true);
        $layers->compile();

        $root = $layers->factory->root;
        [$fromRoot, $fromWindow] = $layers->createWindow()->get('holder')->value;

        Assert::same($fromRoot, $root->get('lazy.root'));
        Assert::count($fromRoot, 0);
        Assert::count($fromWindow, 0);
    }

    public function testLateCompilerPassOfAncestorIsAppliedBeforeDescendants(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('holder', Holder::class)->setPublic(true);
        $layers->root->addCompilerPass(new class implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                $container->register('late', Service::class);
            }
        }, PassConfig::TYPE_BEFORE_REMOVING, -1000);
        $layers->window->register('window.holder', Holder::class)
            ->setArguments([new Reference('late')])
            ->setPublic(true);
        $layers->compile();

        $root = $layers->factory->root;

        Assert::same($layers->createWindow()->get('window.holder')->value, $root->get('late'));
    }

    public function testServiceDependsOnDescendant(): never
    {
        Expect::exception(UnavailableServiceException::class)
            ->withMessageContaining('The "root" layer uses the service "dependency" of the "window" layer')
            ->withPrevious(ServiceNotFoundException::class);

        $layers = new TestingLayers();
        $layers->root->register('consumer', Holder::class)
            ->setArguments([new Reference('dependency')])
            ->setPublic(true);
        $layers->window->register('dependency', Service::class);
        // The nested layers see the service too, but do not own it
        $layers->webview->register('another.consumer', Holder::class)
            ->setArguments([new Reference('dependency')])
            ->setPublic(true);
        $layers->compile();
    }

    public function testServiceDependsOnSibling(): never
    {
        Expect::exception(UnavailableServiceException::class)
            ->withMessageContaining('The "second" layer uses the service "dependency" of the "first" layer');

        $root = new Layer(new LayerDeclaration('root', children: [
            new LayerDeclaration('first'),
            new LayerDeclaration('second'),
        ]));
        [$first, $second] = $root->children;
        $first->container->register('dependency', Service::class);
        $second->container->register('consumer', Holder::class)
            ->setArguments([new Reference('dependency')])
            ->setPublic(true);

        new LayerCompiler()->compile($root);
    }

    public function testServiceRemovedByCompilerPassIsReportedBySymfony(): never
    {
        Expect::exception(ServiceNotFoundException::class);

        $layers = new TestingLayers();
        $layers->window->register('dependency', Service::class);
        $layers->window->register('consumer', Holder::class)
            ->setArguments([new Reference('dependency')])
            ->setPublic(true);
        $layers->window->addCompilerPass(new class implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                $container->removeDefinition('dependency');
            }
        });
        $layers->compile();
    }

    public function testUnknownServiceIsRequestedByCompilerPass(): never
    {
        Expect::exception(ServiceNotFoundException::class);

        $layers = new TestingLayers();
        $layers->window->addCompilerPass(new class implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                $container->findDefinition('unknown');
            }
        });
        $layers->compile();
    }

    public function testUnknownServiceIsReportedBySymfony(): never
    {
        Expect::exception(ServiceNotFoundException::class);

        $layers = new TestingLayers();
        $layers->root->register('dependency', Service::class)->setAbstract(true);
        $layers->window->register('consumer', Holder::class)
            ->setArguments([new Reference('dependency')])
            ->setPublic(true);
        $layers->compile();
    }
}
