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
        $layers->root->setParameter('own', 'root');
        $layers->root->setParameter('env', 'from-%env(BOSON_CONTAINER_TEST)%');
        $layers->root->setParameter('escaped', '100%% of %%own%%');
        $layers->window->setParameter('own', 'window');
        $layers->webview->register('holder', Holder::class)
            ->setArguments([['%env%', '%escaped%', '%own%']])
            ->setPublic(true);
        $layers->compile();

        $webview = $layers->createWebView($layers->createWindow());

        $_ENV['BOSON_CONTAINER_TEST'] = 'value';

        try {
            Assert::same($webview->get('holder')->value, ['from-value', '100% of %own%', 'window']);
        } finally {
            unset($_ENV['BOSON_CONTAINER_TEST']);
        }

        Assert::same($layers->root->getParameter('own'), 'root');
    }
}
