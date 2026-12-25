<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerLoader;

use Boson\Component\Container\ContainerCompiler\LayerLoader\ConfigSection;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Test;

#[Test]
#[Covers(ConfigSection::class)]
final class ConfigSectionTest
{
    public static function getInheritedServices(): iterable
    {
        yield 'own options win' => [
            ['a' => null, '_defaults' => ['public' => false]],
            ['b' => null, '_defaults' => ['public' => true, 'autowire' => true]],
            ['a' => null, '_defaults' => ['public' => false, 'autowire' => true]],
        ];
        yield 'bindings are not inherited' => [
            ['a' => null],
            ['_defaults' => ['bind' => ['parent'], 'public' => true]],
            ['a' => null, '_defaults' => ['public' => true]],
        ];
        yield 'invalid own options' => [['_defaults' => 42], ['_defaults' => ['public' => true]], ['_defaults' => 42]];
        yield 'empty own options' => [['_defaults' => null], ['_defaults' => ['public' => true]], ['_defaults' => null]];
        yield 'invalid parent options' => [['_defaults' => ['public' => true]], ['_defaults' => 42], ['_defaults' => ['public' => true]]];
        yield 'no parent services' => [['a' => null], null, ['a' => null]];
        yield 'no own services' => [null, ['_defaults' => ['public' => true]], null];
    }

    #[DataProvider('getInheritedServices')]
    public function testServicesInheritOptions(?array $services, ?array $parent, ?array $expected): void
    {
        $section = new ConfigSection(['services' => $services, 'parameters' => ['name' => 'own']], 'window')
            ->inherit(new ConfigSection(['services' => $parent, 'parameters' => ['name' => 'parent']], null));

        Assert::same($section->content, ['services' => $expected, 'parameters' => ['name' => 'own']]);
        Assert::same($section->context, 'window');
    }
}
