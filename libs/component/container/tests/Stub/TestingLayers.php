<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerDeclaration;
use Boson\Component\Container\ContainerCompiler\LayerDumper;
use Boson\Component\Container\LayeredContainer;
use Boson\Component\Container\LayeredContainerFactory;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The "root", "window" and "webview" layers, which are
 * executed from the generated code, like in production.
 */
final class TestingLayers
{
    public readonly ContainerBuilder $root;

    public readonly ContainerBuilder $window;

    public readonly ContainerBuilder $webview;

    public private(set) LayeredContainerFactory $factory;

    private readonly Layer $layer;

    public function __construct()
    {
        $this->layer = new Layer(new LayerDeclaration('root', children: [
            new LayerDeclaration('window', children: [new LayerDeclaration('webview')]),
        ]));

        [$window, $webview] = $this->layer->descendants;

        $this->root = $this->layer->container;
        $this->window = $window->container;
        $this->webview = $webview->container;
    }

    /**
     * Each layer uses services of all layers above it.
     */
    public static function createWithPage(): self
    {
        $layers = new self();
        $layers->root->register(Service::class, Service::class);
        $layers->root->setAlias(ServiceInterface::class, Service::class);
        $layers->window->register(Window::class, Window::class)->setSynthetic(true);
        $layers->window->autowire(Title::class)->setPublic(true);
        $layers->webview->autowire(Page::class)->setPublic(true);

        return $layers;
    }

    public function compile(): self
    {
        new LayerCompiler()->compile($this->layer);

        $create = eval(new LayerDumper()->dump(
            layer: $this->layer,
            namespace: 'TestingLayers' . \bin2hex(\random_bytes(8)),
        ));

        $this->factory = $create();

        return $this;
    }

    public function createWindow(Window $window = new Window()): LayeredContainer
    {
        return $this->factory->create('window', services: [$window]);
    }

    public function createWebView(LayeredContainer $window): LayeredContainer
    {
        return $this->factory->create('webview', $window);
    }
}
