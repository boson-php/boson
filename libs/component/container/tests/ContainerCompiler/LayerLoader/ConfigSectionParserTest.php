<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerLoader;

use Boson\Component\Container\ContainerCompiler\LayerLoader\ConfigSectionParser;
use Boson\Component\Container\Exception\InvalidContextException;
use Boson\Component\Container\Exception\UnknownContextException;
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
    public function testEnvironmentAndContextAreNestedInAnyOrder(): void
    {
        // The environment is written first to make sure that
        // it overrides the common part regardless of the order
        $containers = new TestingConfig(['services.yaml' => <<<'YAML'
            when@dev:
                ctx@window:
                    parameters: { outer: dev }
            when@prod:
                ctx@window:
                    parameters: { outer: prod }
                when@dev:
                    parameters: { nested: dev }
            ctx@window:
                when@dev:
                    parameters: { inner: dev }
                when@prod:
                    parameters: { inner: prod }
                parameters: { outer: common, inner: common }
            YAML])->load('dev');

        Assert::same($containers['window']->getParameter('outer'), 'dev');
        Assert::same($containers['window']->getParameter('inner'), 'dev');
        Assert::false($containers['app']->hasParameter('outer'));
        Assert::false($containers['app']->hasParameter('nested'));
    }

    public function testEnvironmentWithoutNameIsNotLoaded(): void
    {
        $containers = new TestingConfig(['services.yaml' => 'when@: { services: { a: { class: stdClass } } }'])->load();

        Assert::same(TestingConfig::getServiceIds($containers['app']), []);
    }

    public function testContextInheritsOptionsOfServices(): void
    {
        $containers = new TestingConfig(['services.yaml' => <<<'YAML'
            services:
                _defaults: { autowire: true }
            ctx@window:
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
        yield 'unknown context' => ['ctx@windwo: ~', UnknownContextException::class, '"app", "window", "webview"'];
        yield 'nested contexts' => [
            'ctx@window: { ctx@webview: ~ }',
            InvalidContextException::class,
            'for the "window" context only',
        ];
        yield 'not an array' => ['ctx@window: 42', InvalidContextException::class, 'must contain an array'];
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
