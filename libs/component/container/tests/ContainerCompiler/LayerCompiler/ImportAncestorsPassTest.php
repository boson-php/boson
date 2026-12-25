<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerCompiler\ImportAncestorsPass;
use Boson\Component\Container\Exception\ServiceConflictException;
use Boson\Component\Container\Tests\Stub\EnvProcessor;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\Page;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\ServiceDecorator;
use Boson\Component\Container\Tests\Stub\ServiceExtension;
use Boson\Component\Container\Tests\Stub\ServiceInterface;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Boson\Component\Container\Tests\Stub\Title;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(ImportAncestorsPass::class)]
final class ImportAncestorsPassTest
{
    public function testTaggedServicesOfAllLayers(): void
    {
        $layers = new TestingLayers();
        $tagged = new TaggedIteratorArgument('tag', needsIndexes: true);

        $layers->root->register('a', Service::class)->addTag('tag');
        $layers->window->register('b', Service::class)->addTag('tag');
        $layers->webview->register('c', Service::class)->addTag('tag');
        $layers->webview->register('iterator', Holder::class)
            ->setArguments([$tagged])
            ->setPublic(true);
        $layers->webview->register('locator', Holder::class)
            ->setArguments([new ServiceLocatorArgument($tagged)])
            ->setPublic(true);
        $layers->compile();

        $root = $layers->factory->root;
        $window = $layers->createWindow();
        $webview = $layers->createWebView($window);

        $services = \iterator_to_array($webview->get('iterator')->value);
        $locator = $webview->get('locator')->value;

        Assert::count($services, 3);
        Assert::same($services['a'], $root->get('a'));
        Assert::same($services['b'], $window->get('b'));
        Assert::same($services['c'], $locator->get('c'));
        Assert::same($locator->get('a'), $root->get('a'));
        Assert::same($locator->get('b'), $window->get('b'));
    }

    public function testAutoconfigurationDoesNotAffectAncestorServices(): void
    {
        $layers = new TestingLayers();
        $layers->root->autowire(Service::class)
            ->setAutoconfigured(true)
            ->setPublic(true);
        $layers->window->registerForAutoconfiguration(ServiceInterface::class)
            ->addTag('tag')
            ->addMethodCall('unknown');
        $layers->compile();

        Assert::false($layers->window->getDefinition(Service::class)->hasTag('tag'));
        Assert::same($layers->window->getDefinition(Service::class)->getMethodCalls(), []);
    }

    public function testEnvironmentProcessorOfAncestor(): void
    {
        $layers = new TestingLayers();
        $layers->root->register(EnvProcessor::class, EnvProcessor::class)
            ->addTag('container.env_var_processor');
        $layers->window->register('holder', Holder::class)
            ->setArguments(['%env(stub:NAME)%'])
            ->setPublic(true);
        $layers->compile();

        Assert::same($layers->createWindow()->get('holder')->value, 'stub-NAME');
    }

    public function testDecoratorIsVisibleInTheLayerAndItsDescendantsOnly(): void
    {
        $layers = TestingLayers::createWithPage();
        $layers->root->getDefinition(Service::class)->setPublic(true);
        $layers->root->register('another', Service::class)->setPublic(true);
        $layers->window->autowire(ServiceDecorator::class)
            ->setDecoratedService(Service::class);
        $layers->compile();

        $root = $layers->factory->root;
        $window = $layers->createWindow();
        $webview = $layers->createWebView($window);

        $decorator = $window->get(Title::class)->service;

        Assert::instanceOf($decorator, ServiceDecorator::class);
        Assert::same($decorator->inner, $root->get(Service::class));
        Assert::instanceOf($root->get(Service::class), Service::class);
        Assert::same($webview->get(Page::class)->service, $decorator);
        Assert::same($webview->get(Service::class), $decorator);
        Assert::same($webview->get('another'), $root->get('another'));
    }

    public function testLayerMayRedefineAncestorAlias(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', Service::class)->setPublic(true);
        $layers->root->setAlias(ServiceInterface::class, 'service')->setPublic(true);
        $layers->root->setAlias('another', 'service')->setPublic(true);
        $layers->window->register('own', Service::class);
        $layers->window->setAlias(ServiceInterface::class, 'own')->setPublic(true);
        $layers->compile();

        $root = $layers->factory->root;
        $window = $layers->createWindow();

        Assert::same($root->get(ServiceInterface::class), $root->get('service'));
        Assert::notSame($window->get(ServiceInterface::class), $root->get('service'));
        Assert::same($window->get('service'), $root->get('service'));
        Assert::same($window->get('another'), $root->get('service'));
    }

    public function testLayerMayReplaceAncestorAliasByService(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', Service::class)->setPublic(true);
        $layers->root->setAlias(ServiceInterface::class, 'service')->setPublic(true);
        $layers->window->register(ServiceInterface::class, Service::class)->setPublic(true);
        $layers->compile();

        $root = $layers->factory->root;

        Assert::notSame($layers->createWindow()->get(ServiceInterface::class), $root->get('service'));
    }

    public function testServiceIsNamedLikeLayer(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('root', Service::class)->setPublic(true);
        $layers->window->register('window', Service::class)->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow();
        $webview = $layers->createWebView($window);

        Assert::same($webview->get('root'), $layers->factory->root->get('root'));
        Assert::same($webview->get('window'), $window->get('window'));
        Assert::instanceOf($webview->get('window'), Service::class);
    }

    public function testLayerDoesNotChangeAncestorAlias(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', Service::class)->setPublic(true);
        $layers->root->setAlias('alias', 'service')->setPublic(true);
        $layers->window->addCompilerPass(new class implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                $container->getAlias('alias')->setPublic(false);
            }
        });
        $layers->compile();

        Assert::true($layers->root->getAlias('alias')->isPublic());
    }

    public function testEqualLocatorsSeeServicesOfTheirLayers(): void
    {
        $layers = new TestingLayers();
        $layers->root->register(Service::class, Service::class)->setPublic(true);
        $layers->window->setAlias(ServiceInterface::class, Service::class);
        $layers->window->autowire(ServiceDecorator::class)
            ->setDecoratedService(Service::class);

        foreach (['root' => $layers->root, 'window' => $layers->window] as $name => $container) {
            $container->register('holder.' . $name, Holder::class)
                ->setArguments([new ServiceLocatorArgument(['key' => new Reference(Service::class)])])
                ->setPublic(true);
        }

        $layers->compile();

        $root = $layers->factory->root;
        $window = $layers->createWindow();

        Assert::instanceOf($root->get('holder.root')->value->get('key'), Service::class);
        Assert::instanceOf($window->get('holder.window')->value->get('key'), ServiceDecorator::class);
    }

    public function testServiceIsAlreadyDefinedInAncestor(): never
    {
        Expect::exception(ServiceConflictException::class)
            ->withMessageContaining('of the "webview" layer is already defined in the "root" layer');

        $layers = new TestingLayers();
        $layers->root->register(Service::class, Service::class);
        $layers->webview->register(Service::class, Service::class);
        $layers->compile();
    }

    public function testAliasIsAlreadyDefinedAsServiceInAncestor(): never
    {
        Expect::exception(ServiceConflictException::class);

        $layers = new TestingLayers();
        $layers->root->register(Service::class, Service::class);
        $layers->window->register('own', Service::class);
        $layers->window->setAlias(Service::class, 'own');
        $layers->compile();
    }

    public function testServiceOfExtensionIsAlreadyDefinedInAncestor(): never
    {
        Expect::exception(ServiceConflictException::class);

        $layers = new TestingLayers();
        $layers->root->register(Service::class, Service::class);
        $layers->window->registerExtension(new ServiceExtension());
        $layers->window->loadFromExtension('stub');
        $layers->compile();
    }

    public function testServiceIsExcludedFromTheLayer(): void
    {
        $layers = new TestingLayers();
        $layers->root->register(Service::class, Service::class)->setPublic(true);
        $this->exclude($layers->window, Service::class);
        $layers->compile();

        $root = $layers->factory->root;

        Assert::same($layers->createWindow()->get(Service::class), $root->get(Service::class));
    }

    public function testInterfaceIsExcludedFromTheLayer(): void
    {
        $layers = TestingLayers::createWithPage();
        $layers->root->getDefinition(Service::class)->setPublic(true);
        $this->exclude($layers->window, ServiceInterface::class);
        $layers->compile();

        $root = $layers->factory->root;

        Assert::same($layers->createWindow()->get(Title::class)->service, $root->get(Service::class));
    }

    public function testAbstractServiceOfAncestorIsNotImported(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', Service::class)->setAbstract(true);
        $layers->window->register('service', Service::class)->setPublic(true);
        $layers->compile();

        Assert::instanceOf($layers->createWindow()->get('service'), Service::class);
    }

    public function testAliasOfAbstractServiceIsNotImported(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', Service::class)->setAbstract(true);
        $layers->root->setAlias('alias', 'service')->setPublic(true);
        $layers->compile();

        Assert::false($layers->window->has('alias'));
    }

    /**
     * Creates the same definition as the "exclude" option of the resource.
     *
     * @param class-string $class
     */
    private function exclude(ContainerBuilder $container, string $class): void
    {
        $container->register($class, $class)
            ->setAbstract(true)
            ->addTag('container.excluded', ['source' => 'test']);
    }
}
