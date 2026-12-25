<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\Layer;
use Boson\Component\Container\Context;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Dumper\PhpDumper;

/**
 * The "app", "window" and "webview" layers, which are
 * executed from the generated code, like in production.
 */
final class TestingLayers
{
    /**
     * @var int<0, max>
     */
    private static int $lastId = 0;

    public readonly ContainerBuilder $app;

    public readonly ContainerBuilder $window;

    public readonly ContainerBuilder $webview;

    /**
     * @var array<non-empty-string, class-string<Container>>
     */
    private array $classes = [];

    public function __construct()
    {
        $this->app = new ContainerBuilder();
        $this->window = new ContainerBuilder();
        $this->webview = new ContainerBuilder();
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
        $context = new Context('app', contexts: [
            new Context('window', services: [Window::class], contexts: [
                new Context('webview'),
            ]),
        ]);

        $containers = [
            'app' => $this->app,
            'window' => $this->window,
            'webview' => $this->webview,
        ];

        new LayerCompiler()->compile(new Layer($context, $containers));

        ++self::$lastId;

        foreach ($containers as $name => $container) {
            $class = 'BosonTestingContainer' . self::$lastId . $name;
            $code = new PhpDumper($container)->dump(['class' => $class]);

            eval(\substr($code, \strlen('<?php')));

            $this->classes[$name] = $class;
        }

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
