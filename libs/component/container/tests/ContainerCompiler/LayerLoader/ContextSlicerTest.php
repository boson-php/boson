<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerLoader;

use Boson\Component\Container\ContainerCompiler\LayerLoader\ConfigSectionParser;
use Boson\Component\Container\ContainerCompiler\LayerLoader\ContextSlicer;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Test;

#[Test]
#[Covers(ContextSlicer::class)]
final class ContextSlicerTest
{
    public static function getImports(): iterable
    {
        yield 'file' => ['nested/services.yaml'];
        yield 'glob' => ['nested/*.yaml'];
        yield 'directory' => ['nested/'];
    }

    #[DataProvider('getImports')]
    public function testCommonImportIsDividedBetweenContexts(string $resource): void
    {
        $containers = new TestingConfig([
            'services.yaml' => "imports: ['$resource']",
            'nested/services.yaml' => <<<'YAML'
                services: { a: { class: stdClass } }
                ctx@window:
                    services: { b: { class: stdClass } }
                YAML,
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['app']), ['a']);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['b']);
        Assert::same(TestingConfig::getServiceIds($containers['webview']), []);
    }

    public function testServicesNextToCommonImportBelongToRoot(): void
    {
        $containers = new TestingConfig([
            'services.yaml' => '{ imports: [nested.yaml], services: { a: { class: stdClass } } }',
            'nested.yaml' => 'ctx@window: { services: { b: { class: stdClass } } }',
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['app']), ['a']);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['b']);
    }

    public function testSectionPathsOfAllContextsAreUnique(): void
    {
        $parser = new ConfigSectionParser(['app', 'window']);
        $paths = [];

        foreach ($parser->contexts as $context) {
            $slicer = new ContextSlicer($context, $parser);

            foreach ([0, 1, 2] as $section) {
                $paths[] = $slicer->createSectionPath('directory/file.yaml', $section);
            }
        }

        Assert::count(\array_unique($paths), 6);
    }

    public function testImportOfContextBelongsToItEntirely(): void
    {
        $containers = new TestingConfig([
            'services.yaml' => 'ctx@window: { imports: [nested.yaml, another.yaml] }',
            'nested.yaml' => 'services: { a: { class: stdClass } }',
            'another.yaml' => 'services: { b: { class: stdClass } }',
        ])->load();

        Assert::same(TestingConfig::getServiceIds($containers['app']), []);
        Assert::same(TestingConfig::getServiceIds($containers['window']), ['a', 'b']);
    }

    public function testCommonImportAfterSectionOfContext(): void
    {
        $containers = new TestingConfig([
            'services.yaml' => 'when@dev: { ctx@window: ~, when@dev: { imports: [nested.yaml] } }',
            'nested.yaml' => 'ctx@window: { services: { a: { class: stdClass } } }',
        ])->load('dev');

        Assert::same(TestingConfig::getServiceIds($containers['window']), ['a']);
    }
}
