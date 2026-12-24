<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests;

use Boson\Component\Saucer\SaucerInterface;
use Testo\Assert;
use Testo\Test;

#[Test]
final class PhpStormMetaTest
{
    private const string PATHNAME = __DIR__ . '/../resources/.phpstorm.meta.php';

    public function testMethodNamesMatchInterface(): void
    {
        $expected = [];

        foreach (new \ReflectionClass(SaucerInterface::class)->getMethods() as $method) {
            $expected[] = $method->name;
        }

        \preg_match(
            pattern: '/registerArgumentsSet\(\'boson_saucer_method_name\',(.+?)\);/s',
            subject: (string) \file_get_contents(self::PATHNAME),
            matches: $arguments,
        );

        \preg_match_all('/\'(\w+)\'/', $arguments[1] ?? '', $names);

        Assert::same($names[1], $expected);
    }
}
