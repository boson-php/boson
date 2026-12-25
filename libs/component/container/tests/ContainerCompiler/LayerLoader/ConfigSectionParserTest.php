<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerLoader;

use Boson\Component\Container\ContainerCompiler\LayerLoader\ConfigSectionParser;
use Boson\Component\Container\Exception\InvalidLayerException;
use Boson\Component\Container\Exception\UnknownLayerException;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(ConfigSectionParser::class)]
final class ConfigSectionParserTest
{
    public function testEnvironmentAndLayerAreNestedInAnyOrder(): void
    {
        // The environment is written first to make sure that
        // it overrides the common part regardless of the order
        $containers = new TestingConfig(['services.yaml' => <<<'YAML'
            when@dev:
                layer@window:
                    parameters: { outer: dev }
            when@prod:
                layer@window:
                    parameters: { outer: prod }
                when@dev:
                    parameters: { nested: dev }
            layer@window:
                when@dev:
                    parameters: { inner: dev }
                when@prod:
                    parameters: { inner: prod }
                parameters: { outer: common, inner: common }
            YAML])->load('dev');

        Assert::same($containers['window']->getParameter('outer'), 'dev');
        Assert::same($containers['window']->getParameter('inner'), 'dev');
        Assert::false($containers['root']->hasParameter('outer'));
        Assert::false($containers['root']->hasParameter('nested'));
    }

    public function testEnvironmentWithoutNameIsNotLoaded(): void
    {
        $containers = new TestingConfig(['services.yaml' => 'when@: { services: { a: { class: stdClass } } }'])->load();

        Assert::same(TestingConfig::getServiceIds($containers['root']), []);
    }

    public function testLayerInheritsOptionsOfServices(): void
    {
        $containers = new TestingConfig(['services.yaml' => <<<'YAML'
            services:
                _defaults: { autowire: true }
            layer@window:
                services:
                    a: { class: stdClass }
                when@dev:
                    services:
                        b: { class: stdClass }
            YAML])->load('dev');

        Assert::true($containers['window']->getDefinition('a')->isAutowired());
        // The same as in Symfony, sections of environments do not inherit anything
        Assert::false($containers['window']->getDefinition('b')->isAutowired());
    }

    public static function getInvalidSections(): iterable
    {
        yield 'unknown layer' => ['layer@windwo: ~', UnknownLayerException::class, '[root, window, webview]'];
        yield 'nested layers' => [
            'layer@window: { layer@webview: ~ }',
            InvalidLayerException::class,
            'for the "window" layer only',
        ];
        yield 'not an array' => ['layer@window: 42', InvalidLayerException::class, 'must contain an array'];
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('getInvalidSections')]
    public function testInvalidSection(string $content, string $exception, string $message): never
    {
        Expect::exception($exception)->withMessageContaining($message);

        new TestingConfig(['services.yaml' => $content])->load();
    }
}
