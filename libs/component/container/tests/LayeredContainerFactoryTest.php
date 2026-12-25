<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests;

use Boson\Component\Container\Exception\ContainerDisposedException;
use Boson\Component\Container\Exception\InvalidParentLayerException;
use Boson\Component\Container\Exception\UnknownLayerException;
use Boson\Component\Container\LayeredContainerFactory;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\ServiceInterface;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(LayeredContainerFactory::class)]
final class LayeredContainerFactoryTest
{
    public function testServicesAreSetByClassOrIdentifier(): void
    {
        $layers = new TestingLayers();
        $layers->window->register(Service::class, Service::class)->setSynthetic(true);
        $layers->window->register(ServiceInterface::class, ServiceInterface::class)->setSynthetic(true);
        $services = [new Service(), ServiceInterface::class => new Service()];

        $window = $layers->compile()->factory->create('window', services: $services);

        Assert::same($window->get(Service::class), $services[0]);
        Assert::same($window->get(ServiceInterface::class), $services[ServiceInterface::class]);
    }

    public function testRootIsAliveAsLongAsNestedContainer(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', Service::class)->setPublic(true);

        $window = $layers->compile()->createWindow();
        $service = $layers->factory->root->get('service');
        unset($layers);

        Assert::same($window->get('service'), $service);
    }

    #[DataSet(['root'])]
    #[DataSet(['unknown'])]
    public function testLayerIsNotNested(string $name): never
    {
        Expect::exception(UnknownLayerException::class)
            ->withMessageContaining('available layers are [window, webview]');

        new TestingLayers()->compile()->factory->create($name);
    }

    public function testParentIsOmitted(): never
    {
        Expect::exception(InvalidParentLayerException::class)
            ->withMessageContaining('must be a container of the "window" layer, but "root" was passed');

        new TestingLayers()->compile()->factory->create('webview');
    }

    public function testParentBelongsToAnotherLayer(): never
    {
        Expect::exception(InvalidParentLayerException::class)
            ->withMessageContaining('must be a container of the "root" layer, but "window" was passed');

        $layers = new TestingLayers()->compile();
        $layers->factory->create('window', $layers->createWindow());
    }

    public function testParentBelongsToAnotherFactory(): never
    {
        Expect::exception(InvalidParentLayerException::class)
            ->withMessageContaining('was not created by the same factory');

        $foreign = new TestingLayers()->compile()->createWindow();

        new TestingLayers()->compile()->factory->create('webview', $foreign);
    }

    public function testParentIsDisposed(): never
    {
        Expect::exception(ContainerDisposedException::class)
            ->withMessageContaining('"window"');

        $layers = new TestingLayers()->compile();
        $window = $layers->createWindow();
        $window->dispose();
        $layers->createWebView($window);
    }
}
