<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerCompiler\ImportedDefinition;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\ServiceInterface;
use Boson\Component\Container\Tests\Stub\Subscriber;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(ImportedDefinition::class)]
final class ImportedDefinitionTest
{
    public function testServiceSubscriberOfAncestor(): void
    {
        $layers = new TestingLayers();
        $layers->app->register(Service::class, Service::class);
        $layers->app->register('own', Service::class);
        $layers->app->setAlias(ServiceInterface::class, Service::class);
        $layers->app->autowire(Subscriber::class)
            ->addTag('container.service_subscriber', ['key' => ServiceInterface::class, 'id' => 'own'])
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $subscriber = $layers->createWindow($app)->get(Subscriber::class);

        Assert::same($subscriber, $app->get(Subscriber::class));
        Assert::instanceOf($subscriber->locator->get(ServiceInterface::class), Service::class);
    }

    public function testNamedServiceLocatorOfAncestor(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', Service::class)->setPublic(true);
        $layers->app->register('locator', ServiceLocator::class)
            ->setArguments([['key' => new Reference('service')]])
            ->addTag('container.service_locator')
            ->setPublic(true);
        $layers->window->register('holder', Holder::class)
            ->setArguments([new Reference('locator')])
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $holder = $layers->createWindow($app)->get('holder');

        Assert::same($holder->value->get('key'), $app->get('service'));
    }

    public function testExternalServiceWithoutClass(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('kernel')
            ->setSynthetic(true)
            ->setPublic(true);
        $layers->compile();

        $kernel = new Service();
        $app = $layers->createApp();
        $app->set('kernel', $kernel);

        Assert::same($layers->createWindow($app)->get('kernel'), $kernel);
    }
}
