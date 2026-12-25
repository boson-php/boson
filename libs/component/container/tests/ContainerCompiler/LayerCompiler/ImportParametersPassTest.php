<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerCompiler\ImportParametersPass;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(ImportParametersPass::class)]
final class ImportParametersPassTest
{
    public function testParametersOfAncestor(): void
    {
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

        $_ENV['BOSON_CONTAINER_TEST'] = 'value';

        try {
            Assert::same($webview->get('holder')->value, ['from-value', '100% of %own%', 'window']);
        } finally {
            unset($_ENV['BOSON_CONTAINER_TEST']);
        }

        Assert::same($app->getParameter('own'), 'app');
    }
}
