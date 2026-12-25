<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerLoader;

use Boson\Component\Container\ContainerCompiler\LayerLoader\ConfigSectionParser;
use Boson\Component\Container\ContainerCompiler\LayerLoader\LayerSlicer;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Test;

#[Test]
#[Covers(LayerSlicer::class)]
final class LayerSlicerTest
{
    public static function getImports(): iterable
    {
        yield 'file' => ['nested/services.yaml'];
        yield 'glob' => ['nested/*.yaml'];
        yield 'directory' => ['nested/'];
    }

    #[DataProvider('getImports')]
    public function testCommonImportIsDividedBetweenLayers(string $resource): void
    {
        $containers = new TestingConfig([
            'services.yaml' => "imports: ['$resource']",
            'nested/services.yaml' => <<<'YAML'
                services: { a: { class: stdClass } }
                layer@window:
                    services: { b: { class: stdClass } }
                YAML,
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['root']), ['a']);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['b']);
        Assert::same(TestingConfig::getServiceIds($containers['webview']), []);
    }

    public function testServicesNextToCommonImportBelongToRoot(): void
    {
        $containers = new TestingConfig([
            'services.yaml' => '{ imports: [nested.yaml], services: { a: { class: stdClass } } }',
            'nested.yaml' => 'layer@window: { services: { b: { class: stdClass } } }',
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['root']), ['a']);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['b']);
    }

    public function testSectionPathsOfAllLayersAreUnique(): void
    {
        $parser = new ConfigSectionParser(['root', 'window']);
        $paths = [];

        foreach ($parser->layers as $layer) {
            $slicer = new LayerSlicer($layer, $parser);

            foreach ([0, 1, 2] as $section) {
                $paths[] = $slicer->createSectionPath('directory/file.yaml', $section);
            }
        }

        Assert::count(\array_unique($paths), 6);
    }

    public function testImportOfLayerBelongsToItEntirely(): void
    {
        $containers = new TestingConfig([
            'services.yaml' => 'layer@window: { imports: [nested.yaml, another.yaml] }',
            'nested.yaml' => 'services: { a: { class: stdClass } }',
            'another.yaml' => 'services: { b: { class: stdClass } }',
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['root']), []);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['a', 'b']);
    }

    public function testCommonImportAfterSectionOfLayer(): void
    {
        $containers = new TestingConfig([
            'services.yaml' => 'when@dev: { layer@window: ~, when@dev: { imports: [nested.yaml] } }',
            'nested.yaml' => 'layer@window: { services: { a: { class: stdClass } } }',
        ])->load('dev');

        Assert::same(TestingConfig::getServiceIds($containers['window']), ['a']);
    }
}
