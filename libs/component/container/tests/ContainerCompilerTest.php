<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests;

use Boson\Component\Container\ContainerCompiler;
use Boson\Component\Container\Context;
use Boson\Component\Container\Tests\Stub\Page;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Boson\Component\Container\Tests\Stub\Title;
use Boson\Component\Container\Tests\Stub\Window;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(ContainerCompiler::class)]
final class ContainerCompilerTest
{
    public function testGeneratedContainersWorkTogether(): void
    {
        $config = new TestingConfig(['services.yaml' => <<<'YAML'
                services:
                    _defaults: { autowire: true, public: true }
                    Boson\Component\Container\Tests\Stub\Service: ~
                    Boson\Component\Container\Tests\Stub\ServiceInterface: '@Boson\Component\Container\Tests\Stub\Service'
                ctx@window:
                    services:
                        Boson\Component\Container\Tests\Stub\Title: ~
                ctx@webview:
                    services:
                        Boson\Component\Container\Tests\Stub\Page: ~
                YAML]);

        $context = new Context('app', contexts: [
            new Context('window', services: [Window::class], contexts: [new Context('webview')]),
        ]);

        $containers = new ContainerCompiler()
            ->compile($context, [$config->directory . '/services.yaml'], __FUNCTION__);

        eval($containers->code);

        $classes = $containers->classes;

        $app = new $classes['app']();
        $window = new $classes['window']();
        $window->set('.context.app', $app);
        $window->set(Window::class, new Window());
        $webview = new $classes['webview']();
        $webview->set('.context.app', $app);
        $webview->set('.context.window', $window);

        $page = $webview->get(Page::class);

        Assert::same($page->title, $window->get(Title::class));
        Assert::same($page->service, $app->get(Service::class));
        Assert::false($app->has(Title::class));
    }

    public function testPathsAreRelativeToTheGivenFile(): void
    {
        $config = new TestingConfig(['services.yaml' => '']);

        // Symfony compares the paths with the real one
        $directory = \realpath($config->directory) . \DIRECTORY_SEPARATOR;
        $context = new Context('app', configure: static function (ContainerBuilder $container) use ($directory): void {
            $container->setParameter('path', $directory . 'public');
        });

        $containers = new ContainerCompiler()->compile(
            context: $context,
            files: [$directory . 'services.yaml'],
            namespace: __FUNCTION__,
            pathname: $directory . 'container.php',
        );

        Assert::string($containers->code)->notContains(\basename($config->directory));
    }
}
