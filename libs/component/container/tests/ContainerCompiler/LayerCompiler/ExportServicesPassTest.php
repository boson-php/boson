<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerCompiler\ExportServicesPass;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\Service;
use Boson\Component\Container\Tests\Stub\TestingLayers;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\ExpressionLanguage\Expression;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(ExportServicesPass::class)]
final class ExportServicesPassTest
{
    public function testServiceUsedByGrandchildOnlyIsExported(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', Service::class);
        $layers->webview->register('holder', Holder::class)
            ->setArguments([new Reference('service')])
            ->setPublic(true);
        $layers->compile();

        $root = $layers->factory->root;
        $webview = $layers->createWebView($layers->createWindow());

        Assert::same($webview->get('holder')->value, $root->get('service'));
        Assert::false($layers->window->has('service'));
    }

    public function testServiceUsedByGrandchildInExpressionOnlyIsExported(): void
    {
        $layers = new TestingLayers();
        $layers->root->register('service', Service::class);
        $layers->webview->register('holder', Holder::class)
            ->setArguments([new Expression('service("service")')])
            ->setPublic(true);
        $layers->compile();

        $root = $layers->factory->root;
        $webview = $layers->createWebView($layers->createWindow());

        Assert::same($webview->get('holder')->value, $root->get('service'));
    }
}
