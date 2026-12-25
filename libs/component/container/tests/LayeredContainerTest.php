<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests;

use Boson\Component\Container\Exception\ContainerDisposedException;
use Boson\Component\Container\LayeredContainer;
use Boson\Component\Container\Tests\Stub\DestructibleService;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\Page;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Boson\Component\Container\Tests\Stub\Title;
use Boson\Component\Container\Tests\Stub\Window;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\DependencyInjection\Reference;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
#[Covers(LayeredContainer::class)]
final class LayeredContainerTest
{
    #[BeforeTest]
    public function disableGarbageCollector(): void
    {
        // The memory must be freed without its help
        \gc_disable();
    }

    #[AfterTest]
    public function enableGarbageCollector(): void
    {
        \gc_enable();
    }

    public function testDisposeFreesObjectsOfDescendantsOnly(): void
    {
        $layers = TestingLayers::createWithPage()->compile();

        $native = new Window();
        $window = $layers->createWindow($native);
        $sibling = $layers->createWindow();
        $webview = $layers->createWebView($window);

        $references = [
            \WeakReference::create($webview->get(Page::class)),
            \WeakReference::create($window->get(Title::class)),
            \WeakReference::create($native),
        ];

        unset($native);
        $window->dispose();

        foreach ($references as $reference) {
            Assert::null($reference->get());
        }

        Assert::true($window->isDisposed);
        Assert::true($webview->isDisposed);
        Assert::false($sibling->isDisposed);
        Assert::instanceOf($sibling->get(Title::class), Title::class);
    }

    public function testDisposedContainerDoesNotHoldAncestors(): void
    {
        $layers = TestingLayers::createWithPage()->compile();

        $window = $layers->createWindow();
        $webview = $layers->createWebView($window);
        $webview->get(Page::class);

        $references = [\WeakReference::create($window), \WeakReference::create($layers->factory->root)];

        $webview->dispose();
        unset($window);

        Assert::null($references[0]->get());

        unset($layers);

        Assert::null($references[1]->get());
    }

    public function testObjectsHoldingTheirContainerAreFreed(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('registry', Holder::class)->setPublic(true);
        $layers->window->register('service', Service::class)->setPublic(true);
        $layers->compile();

        $native = new Window();
        $native->container = $layers->createWindow($native);
        $layers->factory->root->get('registry')->set($native->container);

        $references = [
            \WeakReference::create($native),
            \WeakReference::create($native->container->get('service')),
        ];

        $native->container->dispose();
        unset($native);

        Assert::null($references[0]->get());
        Assert::null($references[1]->get());
    }

    public function testAncestorIsUsableWhileDescendantsAreDisposed(): void
    {
        $layers = new TestingLayers();
        $layers->window->register('service', Service::class)->setPublic(true);
        $layers->webview->register('holder', Holder::class)->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow();
        $webview = $layers->createWebView($window);
        $service = $window->get('service');
        $actual = null;

        $webview->get('holder')->set(new DestructibleService(static function () use ($window, &$actual): void {
            $actual = $window->get('service');
        }));

        $window->dispose();

        Assert::same($actual, $service);
    }

    public function testAncestorsAreDisposedAfterTheLastDescendant(): void
    {
        $layers = new TestingLayers();
        $layers->window->register('service', Service::class)->setPublic(true);
        $layers->window->register('locator', Holder::class)
            ->setArguments([new ServiceLocatorArgument(['key' => new Reference('service')])])
            ->setPublic(true);
        $layers->webview->register('holder', Holder::class)->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow();
        $webview = $layers->createWebView($window);
        $service = $window->get('service');
        $locator = $window->get('locator')->value;
        $actual = null;

        $webview->get('holder')->set(new DestructibleService(static function () use ($locator, &$actual): void {
            $actual = $locator->get('key');
        }));

        unset($window, $webview);

        Assert::same($actual, $service);
    }

    public function testServicesOfAncestorsAreUsableInDestructors(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', Service::class)->setPublic(true);
        $layers->window->register('holder', Holder::class)
            ->setArguments([new ServiceLocatorArgument(['key' => new Reference('service')])])
            ->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow();
        $locator = $window->get('holder')->value;
        $actual = null;

        $window->get('holder')->set(new DestructibleService(static function () use ($locator, &$actual): void {
            $actual = $locator->get('key');
        }));

        $window->dispose();

        Assert::same($actual, $layers->factory->root->get('service'));
    }

    public function testServicesAreNotCreatedAgainByDestructors(): void
    {
        $layers = new TestingLayers();
        $layers->window->register('service', Service::class)->setPublic(true);
        $layers->window->register('holder', Holder::class)->setPublic(true);
        $window = $layers->compile()->createWindow();
        $actual = null;

        $window->get('holder')->set(new DestructibleService(static function () use ($window, &$actual): void {
            $actual = $window->has('service');
        }));

        $window->dispose();

        Assert::false($actual);
    }

    public function testFailedCopyDoesNotDisposeServices(): void
    {
        $layers = new TestingLayers();
        $layers->window->register('service', Service::class)->setPublic(true);
        $window = $layers->compile()->createWindow();
        $service = $window->get('service');
        $isCopied = true;

        try {
            clone $window;
        } catch (\Throwable) {
            $isCopied = false;
        }

        Assert::false($isCopied);
        Assert::same($window->get('service'), $service);
    }

    public function testServicesAreFreedTogetherWithTheContainer(): void
    {
        $layers = new TestingLayers();
        $layers->window->register('service', Service::class)->setPublic(true);
        // The locator refers to the container that stores it
        $layers->window->register('holder', Holder::class)
            ->setArguments([new ServiceLocatorArgument(['key' => new Reference('service')])])
            ->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow();
        $reference = \WeakReference::create($window->get('holder')->value->get('key'));

        unset($window);

        Assert::null($reference->get());
    }

    public function testDisposedContainerIsEmpty(): void
    {
        $layers = new TestingLayers();
        $layers->window->register('service', Service::class)->setPublic(true);
        $layers->window->setParameter('name', 'value');
        $window = $layers->compile()->createWindow();

        Assert::true($window->has('service'));
        Assert::true($window->hasParameter('name'));
        Assert::false($window->initialized('service'));

        $window->get('service');

        Assert::true($window->initialized('service'));

        $window->dispose();

        Assert::false($window->has('service'));
        Assert::false($window->hasParameter('name'));
        Assert::false($window->initialized('service'));
    }

    public static function getActions(): iterable
    {
        yield 'get' => [static fn(LayeredContainer $container) => $container->get('service')];
        yield 'set' => [static fn(LayeredContainer $container) => $container->set('service', new Service())];
        yield 'getParameter' => [static fn(LayeredContainer $container) => $container->getParameter('name')];
    }

    /**
     * @param \Closure(LayeredContainer): mixed $action
     */
    #[DataProvider('getActions')]
    public function testDisposedContainerIsUsed(\Closure $action): never
    {
        Expect::exception(ContainerDisposedException::class)
            ->withMessageContaining('"window"');

        $layers = new TestingLayers();
        $layers->window->register('service', Service::class)->setPublic(true);
        $layers->window->setParameter('name', 'value');
        $window = $layers->compile()->createWindow();
        $window->dispose();

        $action($window);
    }

    public function testMissingServiceIsOptional(): void
    {
        $window = new TestingLayers()->compile()->createWindow();

        Assert::null($window->get('unknown', ContainerInterface::NULL_ON_INVALID_REFERENCE));
        Assert::null($window->get('service_container', ContainerInterface::NULL_ON_INVALID_REFERENCE));
    }

    public function testGeneratedContainerIsNotAvailable(): never
    {
        $window = new TestingLayers()->compile()->createWindow();

        Assert::false($window->has('service_container'));

        Expect::exception(ServiceNotFoundException::class);

        $window->get('service_container');
    }
}
