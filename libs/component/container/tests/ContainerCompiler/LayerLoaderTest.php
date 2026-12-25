<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerDeclaration;
use Boson\Component\Container\ContainerCompiler\LayerLoader;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(LayerLoader::class)]
final class LayerLoaderTest
{
    public function testParametersOfAncestorAreAvailableInFiles(): void
    {
        $config = new TestingConfig(['services.yaml' => <<<'YAML'
            parameters: { file: '%directory%/{Holder}.php', variable: '%env(NAME)%' }
            layer@window:
                services:
                    Boson\Component\Container\Tests\Stub\: { resource: '%file%' }
            YAML]);

        $layer = new LayerDeclaration(
            name: 'root',
            children: [new LayerDeclaration('window')],
            configure: static function (ContainerBuilder $container): void {
                $container->setParameter('directory', \dirname(__DIR__) . '/Stub');
            },
        );

        [$window] = new LayerLoader()->load($layer, [$config->directory . '/services.yaml'])->descendants;

        Assert::true($window->container->hasDefinition(Holder::class));
        // The variable is resolved by the layer that uses it
        Assert::same($window->container->getParameterBag()->all()['variable'], '%env(NAME)%');
    }

    public function testLayerIsConfiguredSeparately(): void
    {
        $config = new TestingConfig(['services.yaml' => '']);
        $actual = [];

        $layer = new LayerLoader()->load(new LayerDeclaration('root', children: [
            new LayerDeclaration(
                name: 'window',
                children: [new LayerDeclaration('webview')],
                configure: static function (ContainerBuilder $container) use (&$actual): void {
                    $actual[] = $container;
                },
            ),
        ]), [$config->directory . '/services.yaml']);

        Assert::same($actual, [$layer->children[0]->container]);
    }

    public function testFilesAreNotMonitoredForChanges(): void
    {
        $config = new TestingConfig(['services.yaml' => '']);
        $layer = new LayerLoader()->load(new LayerDeclaration('root'), [$config->directory . '/services.yaml']);

        Assert::false($layer->container->isTrackingResources());
    }

    public function testAllFilesAreLoaded(): void
    {
        $config = new TestingConfig([
            'a.yaml' => 'parameters: { a: 1, common: a }',
            'b.yaml' => 'parameters: { b: 2, common: b }',
        ]);

        $layer = new LayerLoader()
            ->load(new LayerDeclaration('root'), [$config->directory . '/a.yaml', $config->directory . '/b.yaml']);

        Assert::same($layer->container->getParameterBag()->all(), ['a' => 1, 'common' => 'b', 'b' => 2]);
    }
}
