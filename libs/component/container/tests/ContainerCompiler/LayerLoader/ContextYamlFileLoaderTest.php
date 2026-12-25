<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerLoader;

use Boson\Component\Container\ContainerCompiler\LayerLoader\ContextLoaderFactory;
use Boson\Component\Container\ContainerCompiler\LayerLoader\ContextYamlFileLoader;
use Boson\Component\Container\Tests\Stub\ServiceExtension;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Symfony\Component\Config\Exception\FileLoaderImportCircularReferenceException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(ContextYamlFileLoader::class)]
final class ContextYamlFileLoaderTest
{
    public function testFileWithoutContextsIsLoadedLikeInSymfony(): void
    {
        $config = new TestingConfig(['services.yaml' => <<<'YAML'
            parameters: { name: value }
            services:
                _defaults: { autowire: true, public: true }
                _instanceof:
                    ArrayObject: { tags: [tag] }
                a: { class: ArrayObject, arguments: [!service { class: stdClass }] }
            when@dev:
                services:
                    b: { class: stdClass }
            YAML]);

        $expected = new ContainerBuilder();
        new YamlFileLoader($expected, new FileLocator(), 'dev')
            ->load($config->directory . '/services.yaml');

        $actual = $config->load('dev')['app'];

        Assert::equals($actual->getDefinitions(), $expected->getDefinitions());
        Assert::same($actual->getParameter('name'), 'value');
    }

    public function testInstanceofOfContext(): void
    {
        $containers = new TestingConfig(['services.yaml' => <<<'YAML'
            services: { a: { class: ArrayObject } }
            ctx@window:
                services:
                    _instanceof: { ArrayObject: { tags: [tag] } }
                    b: { class: ArrayObject }
            YAML])->load();

        Assert::same($containers['app']->getDefinition('a')->getInstanceofConditionals(), []);
        Assert::same(\array_keys($containers['window']->getDefinition('b')->getInstanceofConditionals()), ['ArrayObject']);
    }

    public function testAnonymousServicesDoNotReplaceEachOther(): void
    {
        $service = 'services: { %s: { class: ArrayObject, arguments: [!service { class: stdClass, tags: [%s] }] } }';
        $containers = new TestingConfig(['services.yaml' => \implode("\n", [
            \sprintf($service, 'a', 'a'),
            'when@dev: { ' . \sprintf($service, 'b', 'b') . ', ctx@window: { ' . \sprintf($service, 'c', 'c') . ' } }',
        ])])->load('dev');

        $argument = (string) $containers['app']->getDefinition('a')->getArgument(0);

        Assert::true($containers['app']->getDefinition($argument)->hasTag('a'));
        Assert::same(\array_intersect(TestingConfig::getServiceIds($containers['app']), TestingConfig::getServiceIds($containers['window'])), []);
    }

    public function testAnonymousServicesOfSharedFileDoNotReplaceEachOther(): void
    {
        $containers = new TestingConfig([
            'services.yaml' => <<<'YAML'
                imports: [nested.yaml]
                ctx@window: { imports: [nested.yaml] }
                ctx@webview: { imports: [nested.yaml] }
                YAML,
            'nested.yaml' => 'services: { a: { class: ArrayObject, arguments: [!service { class: stdClass }] } }',
        ])->load();

        $ids = [];

        foreach ($containers as $container) {
            $ids[] = (string) $container->getDefinition('a')->getArgument(0);
        }

        Assert::count(\array_unique($ids), 3);
    }

    public function testExtensionOfContext(): void
    {
        $config = new TestingConfig(['services.yaml' => 'ctx@window: { stub: { key: 1 }, when@dev: { stub: { key: 2 } } }']);
        $container = new ContainerBuilder();
        $container->registerExtension(new ServiceExtension());

        new ContextLoaderFactory('dev')
            ->createLoader($config->context, 'window', $container)
            ->load($config->directory . '/services.yaml');

        Assert::same($container->getExtensionConfig('stub'), [['key' => 1], ['key' => 2]]);
    }

    public static function getInvalidFiles(): iterable
    {
        yield 'unknown extension' => ['service: ~', LogicException::class, '"service"'];
        yield 'not an array in the root' => ['42', InvalidArgumentException::class, 'should contain an array'];
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('getInvalidFiles')]
    public function testInvalidFile(string $content, string $exception, string $message): never
    {
        Expect::exception($exception)->withMessageContaining($message);

        new TestingConfig(['services.yaml' => $content])->load();
    }

    #[DataSet(['when@dev: { imports: [nested.yaml] }'])]
    #[DataSet(['ctx@window: { imports: [nested.yaml] }'])]
    public function testCircularImport(string $content): never
    {
        Expect::exception(FileLoaderImportCircularReferenceException::class);

        new TestingConfig([
            'services.yaml' => $content,
            'nested.yaml' => 'when@dev: { imports: [nested.yaml] }',
        ])->load('dev');
    }
}
