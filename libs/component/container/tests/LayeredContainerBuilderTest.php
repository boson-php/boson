<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests;

use Boson\Component\Container\Exception\InvalidLayerException;
use Boson\Component\Container\Exception\UnknownLayerException;
use Boson\Component\Container\LayeredContainerBuilder;
use Boson\Component\Container\Tests\Stub\Page;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Boson\Component\Container\Tests\Stub\Title;
use Boson\Component\Container\Tests\Stub\Window;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(LayeredContainerBuilder::class)]
final class LayeredContainerBuilderTest
{
    public function testLayersWorkTogether(): void
    {
        $config = new TestingConfig(['services.yaml' => <<<'YAML'
            services:
                _defaults: { autowire: true, public: true }
                Boson\Component\Container\Tests\Stub\Service: ~
                Boson\Component\Container\Tests\Stub\ServiceInterface: '@Boson\Component\Container\Tests\Stub\Service'
            layer@window:
                services:
                    Boson\Component\Container\Tests\Stub\Window: { synthetic: true }
                    Boson\Component\Container\Tests\Stub\Title: ~
            layer@webview:
                services:
                    Boson\Component\Container\Tests\Stub\Page: ~
            YAML]);

        $factory = new LayeredContainerBuilder([$config->directory . '/services.yaml'])
            ->withAddedLayer('window')
            ->withAddedLayer('webview', parent: 'window')
            ->build();

        $first = $factory->create('window', services: [new Window()]);
        $second = $factory->create('window');
        $second->set(Window::class, new Window());
        $page = $factory->create('webview', $first)->get(Page::class);

        Assert::same($page->title, $first->get(Title::class));
        Assert::same($page->service, $factory->root->get(Service::class));
        Assert::notSame($second->get(Title::class), $page->title);
        Assert::same($second->get(Title::class)->service, $page->service);
        Assert::false($factory->root->has(Title::class));

        $first->dispose();

        Assert::same($second->get(Service::class), $factory->root->get(Service::class));
    }

    public function testEachLayerHasItsOwnConfiguration(): void
    {
        $config = new TestingConfig(['services.yaml' => 'when@test: { parameters: { env: test } }']);
        $setName = static fn(string $name): \Closure => static function (ContainerBuilder $container) use ($name): void {
            $container->setParameter('name', $name);
        };

        $factory = new LayeredContainerBuilder([$config->directory . '/services.yaml'], 'test')
            ->withAddedLayer('window', configure: $setName('window'))
            // The order of layers must not affect configurations of the previous ones
            ->withAddedLayer('webview', 'window', $setName('webview'))
            ->build(configure: $setName('root'));

        $window = $factory->create('window');

        Assert::same($factory->root->getParameter('name'), 'root');
        Assert::same($window->getParameter('name'), 'window');
        Assert::same($factory->create('webview', $window)->getParameter('name'), 'webview');
        Assert::same($window->getParameter('env'), 'test');
    }

    public function testAddedLayerDoesNotChangeTheBuilder(): never
    {
        $config = new TestingConfig(['services.yaml' => '']);
        $builder = new LayeredContainerBuilder([$config->directory . '/services.yaml']);
        $builder->withAddedLayer('window');
        $factory = $builder->build();

        Expect::exception(UnknownLayerException::class);

        $factory->create('window');
    }

    public function testStoredContainersAreNotCompiledAgain(): void
    {
        $config = new TestingConfig(['services.yaml' => 'parameters: { name: value }']);
        $builder = new LayeredContainerBuilder([$config->directory . '/services.yaml']);
        $calls = 0;
        $configure = static function () use (&$calls): void {
            ++$calls;
        };

        $builder->build($config->directory . '/var/container', $configure);
        \unlink($config->directory . '/services.yaml');
        $factory = $builder->build($config->directory . '/var/container', $configure);

        Assert::same($calls, 1);
        Assert::same($factory->root->getParameter('name'), 'value');
    }

    public function testContainersAreCompiledAgainInDebugMode(): void
    {
        $config = new TestingConfig(['services.yaml' => 'parameters: { name: first }']);
        $builder = new LayeredContainerBuilder([$config->directory . '/services.yaml'], debug: true);

        $first = $builder->build($config->directory . '/var');
        \file_put_contents($config->directory . '/services.yaml', 'parameters: { name: second }');
        $second = $builder->build($config->directory . '/var');

        Assert::same($first->root->getParameter('name'), 'first');
        Assert::same($second->root->getParameter('name'), 'second');
    }

    public function testStoredPathsAreRelative(): void
    {
        $config = new TestingConfig(['services.yaml' => '']);
        // Symfony compares the paths with the real one
        $path = \realpath($config->directory) . \DIRECTORY_SEPARATOR . 'public';

        $factory = new LayeredContainerBuilder([$config->directory . '/services.yaml'])->build(
            directory: $config->directory . '/var',
            configure: static function (ContainerBuilder $container) use ($path): void {
                $container->setParameter('path', $path);
            },
        );

        Assert::same($factory->root->getParameter('path'), $path);
        Assert::string(\file_get_contents($config->directory . '/var/container.php'))
            ->notContains(\basename($config->directory));
    }

    #[DataSet(['window'])]
    #[DataSet(['root'])]
    public function testNameIsAlreadyUsed(string $name): never
    {
        Expect::exception(InvalidLayerException::class)
            ->withMessageContaining('"' . $name . '"');

        new LayeredContainerBuilder(['services.yaml'])
            ->withAddedLayer('window')
            ->withAddedLayer('webview', 'window')
            ->withAddedLayer($name, 'webview');
    }

    #[DataSet(['unknown'])]
    #[DataSet(['webview'])]
    public function testParentIsNotAdded(string $parent): never
    {
        Expect::exception(UnknownLayerException::class)
            ->withMessageContaining('known layers are [root, window]');

        new LayeredContainerBuilder(['services.yaml'])
            ->withAddedLayer('window')
            ->withAddedLayer('webview', $parent);
    }
}
