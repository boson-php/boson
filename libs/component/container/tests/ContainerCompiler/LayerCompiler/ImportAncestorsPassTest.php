<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerCompiler\ImportAncestorsPass;
use Boson\Component\Container\Exception\ServiceConflictException;
use Boson\Component\Container\Tests\Stub\Holder;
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
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\ServiceLocator;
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
        $layers = TestingLayers::createWithPage();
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

    public function testServiceIsAlreadyDefinedInAncestor(): never
    {
        Expect::exception(ServiceConflictException::class)
            ->withMessageContaining('of the "webview" context is already defined in the "app" context');

        $layers = new TestingLayers();
        $layers->app->register(Service::class, Service::class);
        $layers->webview->register(Service::class, Service::class);
        $layers->compile();
    }

    public function testAliasIsAlreadyDefinedAsServiceInAncestor(): never
    {
        Expect::exception(ServiceConflictException::class);

        $layers = new TestingLayers();
        $layers->app->register(Service::class, Service::class);
        $layers->window->register('own', Service::class);
        $layers->window->setAlias(Service::class, 'own');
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
        $layers = TestingLayers::createWithPage();
        $layers->app->getDefinition(Service::class)->setPublic(true);
        $this->exclude($layers->window, ServiceInterface::class);
        $layers->compile();

        $app = $layers->createApp();

        Assert::same($layers->createWindow($app)->get(Title::class)->service, $app->get(Service::class));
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

    public function testAliasOfAbstractServiceIsNotImported(): void
    {
        $layers = new TestingLayers();
        $layers->app->register('service', Service::class)->setAbstract(true);
        $layers->app->setAlias('alias', 'service')->setPublic(true);
        $layers->compile();

        Assert::false($layers->window->has('alias'));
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
