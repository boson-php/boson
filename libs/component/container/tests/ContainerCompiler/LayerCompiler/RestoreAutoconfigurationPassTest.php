<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerCompiler\RestoreAutoconfigurationPass;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\IndexedService;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PriorityTaggedServiceTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
#[Covers(RestoreAutoconfigurationPass::class)]
final class RestoreAutoconfigurationPassTest
{
    #[DataSet([true, 'custom'])]
    #[DataSet([false, 'service'])]
    public function testAttributeOfAncestorService(bool $isAutoconfigured, string $index): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', IndexedService::class)
            ->setAutoconfigured($isAutoconfigured)
            ->addTag('tag');
        $layers->window->register('holder', Holder::class)
            ->setArguments([new TaggedIteratorArgument('tag', needsIndexes: true)])
            ->setPublic(true);
        $layers->compile();

        $services = $layers->createWindow($layers->createApp())->get('holder')->value;

        Assert::same(\array_keys(\iterator_to_array($services)), [$index]);
    }

    public function testAttributeIsAvailableInCompilerPassOfTheLayer(): void
    {
        $pass = new class implements CompilerPassInterface {
            use PriorityTaggedServiceTrait;

            public array $services = [];

            public function process(ContainerBuilder $container): void
            {
                $this->services = $this->findAndSortTaggedServices(
                    new TaggedIteratorArgument('tag', needsIndexes: true),
                    $container,
                );
            }
        };

        $layers = new TestingLayers();
        $layers->app->register('service', IndexedService::class)
            ->setAutoconfigured(true)
            ->addTag('tag');
        $layers->window->addCompilerPass($pass);
        $layers->compile();

        Assert::same(\array_keys($pass->services), ['custom']);
    }
}
