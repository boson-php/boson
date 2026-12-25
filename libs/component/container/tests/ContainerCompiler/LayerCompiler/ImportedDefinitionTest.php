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
        $layers->root->register(Service::class, Service::class);
        $layers->root->register('own', Service::class);
        $layers->root->setAlias(ServiceInterface::class, Service::class);
        $layers->root->autowire(Subscriber::class)
            ->addTag('container.service_subscriber', ['key' => ServiceInterface::class, 'id' => 'own'])
            ->setPublic(true);
        $layers->compile();

        $root = $layers->factory->root;
        $subscriber = $layers->createWindow()->get(Subscriber::class);

        Assert::same($subscriber, $root->get(Subscriber::class));
        Assert::instanceOf($subscriber->locator->get(ServiceInterface::class), Service::class);
    }

    public function testNamedServiceLocatorOfAncestor(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', Service::class)->setPublic(true);
        $layers->root->register('locator', ServiceLocator::class)
            ->setArguments([['key' => new Reference('service')]])
            ->addTag('container.service_locator')
            ->setPublic(true);
        $layers->window->register('holder', Holder::class)
            ->setArguments([new Reference('locator')])
            ->setPublic(true);
        $layers->compile();

        $root = $layers->factory->root;
        $holder = $layers->createWindow()->get('holder');

        Assert::same($holder->value->get('key'), $root->get('service'));
    }

    public function testExternalServiceWithoutClass(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('kernel')
            ->setSynthetic(true)
            ->setPublic(true);
        $layers->compile();

        Assert::true($layers->createWindow()->has('kernel'));
    }
}
