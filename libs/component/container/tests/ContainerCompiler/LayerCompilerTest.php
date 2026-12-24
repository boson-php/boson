<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\Context;
use Boson\Component\Container\Exception\DependencyOnDescendantException;
use Boson\Component\Container\Exception\ImportedServiceModifiedException;
use Boson\Component\Container\Exception\ServiceConflictException;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\HolderFactory;
use Boson\Component\Container\Tests\Stub\Page;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\ServiceDecorator;
use Boson\Component\Container\Tests\Stub\ServiceExtension;
use Boson\Component\Container\Tests\Stub\ServiceInterface;
use Boson\Component\Container\Tests\Stub\Subscriber;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Boson\Component\Container\Tests\Stub\Title;
use Boson\Component\Container\Tests\Stub\Window;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\ExpressionLanguage\Expression;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(LayerCompiler::class)]
final class LayerCompilerTest
{
    public function testAncestorServiceIsTheSameInAllLayers(): void
    {
        $layers = $this->createLayersWithPage();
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
        $layers = $this->createLayersWithPage()->compile();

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
        $layers = $this->createLayersWithPage()->compile();

        $app = $layers->createApp();
        $window = $layers->createWindow($app);
        $webview = $layers->createWebView($app, $window);

        Assert::same($webview->get(Page::class)->window, $window->get(Window::class));
    }

    public function testUnusedPrivateServiceIsRemoved(): void
    {
        $layers = $this->createLayersWithPage();
        $layers->app->register('unused', Holder::class);
        $layers->compile();

        Assert::false($layers->app->has('unused'));
        Assert::false($layers->window->has('unused'));
    }

    public function testServiceUsedByGrandchildOnlyIsExported(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', Service::class);
        $layers->webview->register('holder', Holder::class)
            ->setArguments([new Reference('service')])
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $webview = $layers->createWebView($app, $layers->createWindow($app));

        Assert::same($webview->get('holder')->value, $app->get('service'));
        Assert::false($layers->window->has('service'));
    }

    public function testServiceUsedInMethodCallAndPropertyIsExported(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('a', Service::class);
        $layers->app->register('b', Service::class);
        $layers->window->register('call', Holder::class)
            ->addMethodCall('set', [new Reference('a')])
            ->setPublic(true);
        $layers->window->register('property', Holder::class)
            ->setProperty('value', new Reference('b'))
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $window = $layers->createWindow($app);

        Assert::same($window->get('call')->value, $app->get('a'));
        Assert::same($window->get('property')->value, $app->get('b'));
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

    public function testTaggedServicesOfAllLayers(): void
    {
        $layers = new TestingLayers();
        $tagged = new TaggedIteratorArgument('tag', needsIndexes: true);

        $layers->app->register('a', Service::class)->addTag('tag');
        $layers->window->register('b', Service::class)->addTag('tag');
        $layers->webview->register('c', Service::class)->addTag('tag');
        $layers->webview->register('iterator', Holder::class)
            ->setArguments([$tagged])
            ->setPublic(true);
        $layers->webview->register('locator', Holder::class)
            ->setArguments([new ServiceLocatorArgument($tagged)])
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $window = $layers->createWindow($app);
        $webview = $layers->createWebView($app, $window);

        $services = \iterator_to_array($webview->get('iterator')->value);
        $locator = $webview->get('locator')->value;

        Assert::count($services, 3);
        Assert::same($services['a'], $app->get('a'));
        Assert::same($services['b'], $window->get('b'));
        Assert::same($services['c'], $locator->get('c'));
        Assert::same($locator->get('a'), $app->get('a'));
        Assert::same($locator->get('b'), $window->get('b'));
    }

    public function testAutoconfigurationDoesNotAffectAncestorServices(): void
    {
        $layers = new TestingLayers();
        $layers->app->autowire(Service::class)
            ->setAutoconfigured(true)
            ->setPublic(true);
        $layers->window->registerForAutoconfiguration(ServiceInterface::class)
            ->addTag('tag')
            ->addMethodCall('unknown');
        $layers->compile();

        Assert::false($layers->window->getDefinition(Service::class)->hasTag('tag'));
        Assert::same($layers->window->getDefinition(Service::class)->getMethodCalls(), []);
    }

    public function testDecoratorIsVisibleInTheLayerAndItsDescendantsOnly(): void
    {
        $layers = $this->createLayersWithPage();
        $layers->app->getDefinition(Service::class)->setPublic(true);
        $layers->window->autowire(ServiceDecorator::class)
            ->setDecoratedService(Service::class);
        $layers->compile();

        $app = $layers->createApp();
        $window = $layers->createWindow($app);
        $webview = $layers->createWebView($app, $window);

        $decorator = $window->get(Title::class)->service;

        Assert::instanceOf($decorator, ServiceDecorator::class);
        Assert::same($decorator->inner, $app->get(Service::class));
        Assert::instanceOf($app->get(Service::class), Service::class);
        Assert::same($webview->get(Page::class)->service, $decorator);
        Assert::same($webview->get(Service::class), $decorator);
    }

    public function testLayerMayRedefineAncestorAlias(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', Service::class)->setPublic(true);
        $layers->app->setAlias(ServiceInterface::class, 'service')->setPublic(true);
        $layers->window->register('own', Service::class);
        $layers->window->setAlias(ServiceInterface::class, 'own')->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $window = $layers->createWindow($app);

        Assert::same($app->get(ServiceInterface::class), $app->get('service'));
        Assert::notSame($window->get(ServiceInterface::class), $app->get('service'));
        Assert::same($window->get('service'), $app->get('service'));
    }

    public function testServiceSubscriberOfAncestor(): void
    {
        $layers = new TestingLayers();
        $layers->app->register(Service::class, Service::class);
        $layers->app->setAlias(ServiceInterface::class, Service::class);
        $layers->app->autowire(Subscriber::class)
            ->addTag('container.service_subscriber')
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

    public function testEqualLocatorsSeeServicesOfTheirLayers(): void
    {
        $layers = new TestingLayers();
        $layers->app->register(Service::class, Service::class)->setPublic(true);
        $layers->window->setAlias(ServiceInterface::class, Service::class);
        $layers->window->autowire(ServiceDecorator::class)
            ->setDecoratedService(Service::class);

        foreach (['app' => $layers->app, 'window' => $layers->window] as $name => $container) {
            $container->register('holder.' . $name, Holder::class)
                ->setArguments([new ServiceLocatorArgument(['key' => new Reference(Service::class)])])
                ->setPublic(true);
        }

        $layers->compile();

        $app = $layers->createApp();
        $window = $layers->createWindow($app);

        Assert::instanceOf($app->get('holder.app')->value->get('key'), Service::class);
        Assert::instanceOf($window->get('holder.window')->value->get('key'), ServiceDecorator::class);
    }

    public function testParametersOfAncestor(): void
    {
        $_ENV['BOSON_CONTAINER_TEST'] = 'value';

        $layers = new TestingLayers();
        $layers->app->setParameter('env', 'from-%env(BOSON_CONTAINER_TEST)%');
        $layers->app->setParameter('escaped', '100%% of %%own%%');
        $layers->app->setParameter('own', 'app');
        $layers->window->setParameter('own', 'window');
        $layers->webview->register('holder', Holder::class)
            ->setArguments([['%env%', '%escaped%', '%own%']])
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $webview = $layers->createWebView($app, $layers->createWindow($app));

        Assert::same($webview->get('holder')->value, ['from-value', '100% of %own%', 'window']);
        Assert::same($app->getParameter('own'), 'app');
    }

    public function testEnvironmentVariableUsedByAncestorOnly(): void
    {
        $_ENV['BOSON_CONTAINER_TEST'] = 'value';

        $layers = new TestingLayers();
        $layers->app->register('holder', Holder::class)
            ->setArguments(['%env(BOSON_CONTAINER_TEST)%'])
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();

        Assert::same($layers->createWindow($app)->get('holder')->value, 'value');
    }

    public function testServiceIsAlreadyDefinedInAncestor(): never
    {
        Expect::exception(ServiceConflictException::class)
            ->withMessageContaining('of the "webview" context is already defined in the "app" context');

        $layers = new TestingLayers();
        $layers->app->register(Service::class, Service::class);
        $layers->webview->register(Service::class, Service::class);
        $layers->compile();
    }

    public function testServiceOfExtensionIsAlreadyDefinedInAncestor(): never
    {
        Expect::exception(ServiceConflictException::class);

        $layers = new TestingLayers();
        $layers->app->register(Service::class, Service::class);
        $layers->window->registerExtension(new ServiceExtension());
        $layers->window->loadFromExtension('stub');
        $layers->compile();
    }

    public function testExternalServiceIsAlreadyDefinedInAncestor(): never
    {
        Expect::exception(ServiceConflictException::class);

        $layers = new TestingLayers();
        $layers->app->register(Window::class, Window::class);
        $layers->compile();
    }

    public function testCompilerPassModifiesAncestorService(): never
    {
        Expect::exception(ImportedServiceModifiedException::class)
            ->withMessageContaining('belongs to the "app" context and cannot be modified by the "window"');

        $layers = new TestingLayers();
        $layers->app->register('holder', Holder::class)->setPublic(true);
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
    }

    /**
     * @param \Closure(Definition): mixed $modify
     */
    #[DataProvider('getModifications')]
    public function testLateCompilerPassModifiesAncestorService(\Closure $modify): never
    {
        Expect::exception(ImportedServiceModifiedException::class);

        $layers = new TestingLayers();
        $layers->app->register('holder', Holder::class)->setPublic(true);
        $layers->window->addCompilerPass(new class ($modify) implements CompilerPassInterface {
            public function __construct(
                private \Closure $modify,
            ) {}

            public function process(ContainerBuilder $container): void
            {
                ($this->modify)($container->getDefinition('holder'));
            }
        }, PassConfig::TYPE_BEFORE_REMOVING, -1000);
        $layers->compile();
    }

    public function testAncestorServiceIsUsedAsParent(): never
    {
        Expect::exception(ImportedServiceModifiedException::class)
            ->withMessageContaining('"child"')
            ->withMessageContaining('"app"');

        $layers = new TestingLayers();
        $layers->app->register('base', Holder::class)->setPublic(true);
        $layers->window->registerChild('child', 'base')
            ->addMethodCall('set', [42])
            ->setPublic(true);
        $layers->compile();
    }

    public function testServiceIsExcludedFromTheLayer(): void
    {
        $layers = new TestingLayers();
        $layers->app->register(Service::class, Service::class)->setPublic(true);
        $this->exclude($layers->window, Service::class);
        $layers->compile();

        $app = $layers->createApp();

        Assert::same($layers->createWindow($app)->get(Service::class), $app->get(Service::class));
    }

    public function testInterfaceIsExcludedFromTheLayer(): void
    {
        $layers = $this->createLayersWithPage();
        $layers->app->getDefinition(Service::class)->setPublic(true);
        $this->exclude($layers->window, ServiceInterface::class);
        $layers->compile();

        $app = $layers->createApp();

        Assert::same($layers->createWindow($app)->get(Title::class)->service, $app->get(Service::class));
    }

    public function testDecoratedServiceIsExcludedFromTheLayer(): void
    {
        $layers = $this->createLayersWithPage();
        $layers->app->autowire(ServiceDecorator::class)
            ->setDecoratedService(Service::class);
        $layers->window->register('holder', Holder::class)
            ->setArguments([new Reference(Service::class)])
            ->setPublic(true);
        $this->exclude($layers->window, Service::class);
        $layers->compile();

        $window = $layers->createWindow($layers->createApp());

        Assert::instanceOf($window->get('holder')->value, ServiceDecorator::class);
    }

    public function testNumericIdentifiers(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('42', Service::class)->setPublic(true);
        $layers->app->setAlias('23', '42')->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $window = $layers->createWindow($app);

        Assert::same($window->get('42'), $app->get('42'));
        Assert::same($window->get('23'), $app->get('42'));
    }

    public function testAbstractServiceOfAncestorIsNotImported(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', Service::class)->setAbstract(true);
        $layers->window->register('service', Service::class)->setPublic(true);
        $layers->compile();

        Assert::instanceOf($layers->createWindow($layers->createApp())->get('service'), Service::class);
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

    public function testServicesUsedByFactoryAndConfiguratorAreExported(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('factory', HolderFactory::class);
        $layers->app->register('configurator', HolderFactory::class);
        $layers->window->register('created', Holder::class)
            ->setFactory([new Reference('factory'), 'create'])
            ->setPublic(true);
        $layers->window->register('configured', Holder::class)
            ->setConfigurator([new Reference('configurator'), 'configure'])
            ->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow($layers->createApp());

        Assert::same($window->get('created')->value, 'created');
        Assert::same($window->get('configured')->value, 'configured');
    }

    public function testServiceUsedByGrandchildInExpressionOnlyIsExported(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', Service::class);
        $layers->webview->register('holder', Holder::class)
            ->setArguments([new Expression('service("service")')])
            ->setPublic(true);
        $layers->compile();

        $app = $layers->createApp();
        $webview = $layers->createWebView($app, $layers->createWindow($app));

        Assert::same($webview->get('holder')->value, $app->get('service'));
    }

    public function testExpressionInsideInlinedService(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', Service::class);
        $layers->window->register('inner', Holder::class)
            ->addMethodCall('set', [new Expression('service("service").name')]);
        $layers->window->register('outer', Holder::class)
            ->setArguments([new Reference('inner')])
            ->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow($layers->createApp());

        Assert::same($window->get('outer')->value->value, 'service');
    }

    public function testExpressionAsFactory(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('factory', HolderFactory::class);
        $layers->window->register('holder', Holder::class)
            ->setFactory('@=service("factory").create()')
            ->setPublic(true);
        $layers->compile();

        $window = $layers->createWindow($layers->createApp());

        Assert::same($window->get('holder')->value, 'created');
    }

    public function testVisibilityDoesNotDependOnTheOrderOfSiblings(): void
    {
        $context = new Context('app', contexts: [
            new Context('one', contexts: [new Context('nested')]),
            new Context('two'),
        ]);

        $containers = [
            'app' => new ContainerBuilder(),
            'one' => new ContainerBuilder(),
            'nested' => new ContainerBuilder(),
            'two' => new ContainerBuilder(),
        ];

        $containers['app']->register('service', Service::class);

        foreach (['one', 'nested'] as $name) {
            $containers[$name]->register('holder.' . $name, Holder::class)
                ->setArguments([new Reference('service')])
                ->setPublic(true);
        }

        new LayerCompiler()->compile(new Layer($context, $containers));

        Assert::true($containers['app']->getDefinition('service')->isPublic());
        Assert::false($containers['two']->has('service'));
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

    public function testMissingServiceOfNestedLayerIsNotAttributedToAncestor(): never
    {
        Expect::exception(ServiceNotFoundException::class);

        $context = new Context('app', contexts: [new Context('one'), new Context('two')]);
        $containers = [
            'app' => new ContainerBuilder(),
            'one' => new ContainerBuilder(),
            'two' => new ContainerBuilder(),
        ];

        $containers['app']->register('service', Service::class);
        $containers['app']->setAlias('alias', 'service')->setPublic(true);
        $containers['one']->register('alias', Holder::class)
            ->setArguments([new Reference('dependency')])
            ->setPublic(true);
        $containers['two']->register('dependency', Service::class);

        new LayerCompiler()->compile(new Layer($context, $containers));
    }

    public function testServiceDependsOnGrandchild(): never
    {
        Expect::exception(DependencyOnDescendantException::class)
            ->withMessageContaining('"consumer" of the "app" context cannot depend on the service "dependency"')
            ->withMessageContaining('nested "webview" context');

        $layers = new TestingLayers();
        $layers->app->register('consumer', Holder::class)
            ->setArguments([new Reference('dependency')])
            ->setPublic(true);
        $layers->webview->register('dependency', Service::class);
        $layers->compile();
    }

    public function testNestedServiceDependsOnItsDescendant(): never
    {
        Expect::exception(DependencyOnDescendantException::class)
            ->withMessageContaining('"consumer" of the "window" context');

        $layers = new TestingLayers();
        $layers->window->register('consumer', Holder::class)
            ->setArguments([new Reference('dependency')])
            ->setPublic(true);
        $layers->webview->register('dependency', Service::class);
        $layers->compile();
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

    private function createLayersWithPage(): TestingLayers
    {
        $layers = new TestingLayers();
        $layers->app->register(Service::class, Service::class);
        $layers->app->setAlias(ServiceInterface::class, Service::class);
        $layers->window->autowire(Title::class)->setPublic(true);
        $layers->webview->autowire(Page::class)->setPublic(true);

        return $layers;
    }
}
