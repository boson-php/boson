<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerDumper;
use Boson\Component\Container\Context;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The "app", "window" and "webview" layers, which are
 * executed from the generated code, like in production.
 */
final class TestingLayers
{
    public readonly ContainerBuilder $app;

    public readonly ContainerBuilder $window;

    public readonly ContainerBuilder $webview;

    private readonly Layer $layer;

    /**
     * @var array<non-empty-string, class-string<Container>>
     */
    private array $classes = [];

    public function __construct()
    {
        $this->layer = new Layer(new Context('app', contexts: [
            new Context('window', services: [Window::class], contexts: [
                new Context('webview'),
            ]),
        ]));

        [$window, $webview] = $this->layer->descendants;

        $this->app = $this->layer->container;
        $this->window = $window->container;
        $this->webview = $webview->container;
    }

    /**
     * Each layer uses services of all layers above it.
     */
    public static function createWithPage(): self
    {
        $layers = new self();
        $layers->app->register(Service::class, Service::class);
        $layers->app->setAlias(ServiceInterface::class, Service::class);
        $layers->window->autowire(Title::class)->setPublic(true);
        $layers->webview->autowire(Page::class)->setPublic(true);

        return $layers;
    }

    public function compile(): self
    {
        new LayerCompiler()->compile($this->layer);

        $compiled = new LayerDumper()->dump($this->layer, 'TestingLayers' . \bin2hex(\random_bytes(8)));
        $this->classes = $compiled->classes;

        eval($compiled->code);

        return $this;
    }

    public function createApp(): Container
    {
        return new $this->classes['app']();
    }

    public function createWindow(Container $app): Container
    {
        $window = new $this->classes['window']();
        $window->set('.context.app', $app);
        $window->set(Window::class, new Window());

        return $window;
    }

    public function createWebView(Container $app, Container $window): Container
    {
        $webview = new $this->classes['webview']();
        $webview->set('.context.app', $app);
        $webview->set('.context.window', $window);

        return $webview;
    }
}
