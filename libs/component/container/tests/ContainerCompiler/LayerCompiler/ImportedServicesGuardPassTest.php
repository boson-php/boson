<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerCompiler\ImportedServicesGuardPass;
use Boson\Component\Container\Exception\ImportedServiceModifiedException;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(ImportedServicesGuardPass::class)]
final class ImportedServicesGuardPassTest
{
    public function testCompilerPassModifiesAncestorService(): never
    {
        Expect::exception(ImportedServiceModifiedException::class)
            ->withMessageContaining('belongs to the "root" layer and cannot be modified by the "window"');

        $layers = new TestingLayers();
        $layers->root->register('holder', Holder::class)->setPublic(true);
        $layers->window->addCompilerPass(new class implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                $container->getDefinition('holder')->addMethodCall('set', [42]);
            }
        });
        $layers->compile();
    }

    public static function getModifications(): iterable
    {
        yield 'argument' => [static fn(Definition $definition) => $definition->setArguments(['another'])];
        yield 'property' => [static fn(Definition $definition) => $definition->setProperty('value', 42)];
        yield 'configurator' => [static fn(Definition $definition) => $definition->setConfigurator('strlen')];
        yield 'factory' => [static fn(Definition $definition) => $definition->setFactory(null)];
        yield 'sharing' => [static fn(Definition $definition) => $definition->setShared(true)];
        yield 'laziness' => [static fn(Definition $definition) => $definition->setLazy(true)];
    }

    /**
     * @param \Closure(Definition): mixed $modify
     */
    #[DataProvider('getModifications')]
    public function testLateCompilerPassModifiesAncestorService(\Closure $modify): never
    {
        Expect::exception(ImportedServiceModifiedException::class);

        $layers = new TestingLayers();
        $layers->root->register('holder', Holder::class)->setPublic(true);
        $layers->window->addCompilerPass(new class ($modify) implements CompilerPassInterface {
            public function __construct(
                private \Closure $modify,
            ) {}

            public function process(ContainerBuilder $container): void
            {
                ($this->modify)($container->getDefinition('holder'));
            }
        }, PassConfig::TYPE_AFTER_REMOVING, \PHP_INT_MIN);
        $layers->compile();
    }

    public function testServiceIsCreatedByFactoryOfTheLayer(): void
    {
        $layers = new TestingLayers();
        // The private factory used once becomes a part of the service
        $layers->window->register('factory', \ArrayObject::class)->setPublic(true);
        $layers->window->register('service', \ArrayIterator::class)
            ->setFactory([new Reference('factory'), 'getIterator'])
            ->setPublic(true);
        $layers->compile();

        Assert::instanceOf($layers->createWindow()->get('service'), \ArrayIterator::class);
    }

    public function testAncestorServiceIsUsedAsParentOfInlineService(): never
    {
        Expect::exception(ImportedServiceModifiedException::class)
            ->withMessageContaining('"holder"')
            ->withMessageContaining('"root"');

        $layers = new TestingLayers();
        $layers->root->register('base', Holder::class)->setPublic(true);
        $layers->window->register('holder', Holder::class)
            ->setArguments([new ChildDefinition('base')->addMethodCall('set', [42])])
            ->setPublic(true);
        $layers->compile();
    }
}
