<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\LayeredContainer;

use Boson\Component\Container\LayeredContainer\GeneratedContainer;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\ResettableService;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Reference;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(GeneratedContainer::class)]
final class GeneratedContainerTest
{
    public function testServicesAreNotReset(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', ResettableService::class)->setPublic(true);
        $layers->window->register('decorator', ResettableService::class)
            ->setDecoratedService('service')
            ->setArguments([new Reference('.inner')]);
        $layers->window->register('private', ResettableService::class);

        // The private service used once becomes a part of its consumer
        foreach (['first', 'second'] as $id) {
            $layers->window->register($id, Holder::class)
                ->setArguments([new Reference('private')])
                ->setPublic(true);
        }

        $layers->compile();

        $root = $layers->factory->root;
        $window = $layers->createWindow();
        $decorator = $window->get('service');
        $private = $window->get('first')->value;

        $window->dispose();

        Assert::notSame($decorator, $root->get('service'));
        Assert::same($decorator->resets, 0);
        Assert::same($private->resets, 0);
        Assert::same($root->get('service')->resets, 0);
    }

    public function testExternalObjectIsNotReset(): void
    {
        $service = new ResettableService();
        $container = new class extends GeneratedContainer {};
        $container->set('service', $service);

        $container->clear();

        Assert::same($service->resets, 0);
        Assert::false($container->has('service'));
    }

    public function testContainerWithoutParameters(): never
    {
        $root = new TestingLayers()->compile()->factory->root;

        Assert::false($root->hasParameter('name'));

        Expect::exception(ParameterNotFoundException::class);

        $root->getParameter('name');
    }

    public function testParametersAreReadonly(): never
    {
        Expect::exception(LogicException::class);

        new TestingLayers()->compile()->factory->root->setParameter('name', 'value');
    }
}
