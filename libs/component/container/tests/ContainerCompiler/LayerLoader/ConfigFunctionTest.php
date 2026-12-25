<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerLoader;

use Boson\Component\Container\ContainerCompiler\LayerLoader\ConfigFunction;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\DependencyInjection\Attribute\WhenNot;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(ConfigFunction::class)]
final class ConfigFunctionTest
{
    public static function getConditions(): iterable
    {
        yield 'when' => [#[When('prod')] #[When('dev')] static fn() => null, true];
        yield 'another when' => [#[When('prod')] static fn() => null, false];
        yield 'when not' => [#[WhenNot('dev')] static fn() => null, false];
        yield 'another when not' => [#[WhenNot('prod')] static fn() => null, true];
        yield 'no conditions' => [static fn() => null, true];
    }

    #[DataProvider('getConditions')]
    public function testFunctionIsLimitedByEnvironment(\Closure $function, bool $isEnabled): void
    {
        Assert::same(new ConfigFunction($function, 'file.php')->isEnabled('dev'), $isEnabled);
    }

    public static function getParameters(): iterable
    {
        yield 'layer' => [static fn(string $layer) => null, true];
        yield 'nullable layer' => [static fn(?string $layer) => null, true];
        yield 'another name' => [static fn(string $env) => null, false];
        yield 'another type' => [static fn(?ContainerBuilder $layer) => null, false];
        yield 'without type' => [static fn($layer) => null, false];
    }

    #[DataProvider('getParameters')]
    public function testLayerIsRecognizedByTypeAndName(\Closure $function, bool $isLayerAware): void
    {
        Assert::same(new ConfigFunction($function, 'file.php')->isLayerAware, $isLayerAware);
    }

    public function testArgumentsArePassedByTypeAndName(): void
    {
        $container = new ContainerBuilder();
        $actual = [];

        new ConfigFunction(static function (?string $env, ?ContainerBuilder $layer) use (&$actual): void {
            $actual = [$env, $layer];
        }, 'file.php')->call([
            ContainerBuilder::class => $container,
            ConfigFunction::ENVIRONMENT_PARAMETER => 'dev',
        ]);

        Assert::same($actual, ['dev', $container]);
    }

    public function testUnknownArgument(): never
    {
        Expect::exception(InvalidArgumentException::class)
            ->withMessageContaining('"$name" for "file.php"');

        new ConfigFunction(static fn($name) => null, 'file.php')->call([]);
    }
}
