<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests\Headers\ParameterizedHeader;

use Boson\Component\Http\Component\Headers\ParameterizedHeader\Rfc9110ParameterizedHeaderFactory;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Test;

#[Test]
final class Rfc9110ParameterizedHeaderFactoryTest
{
    /**
     * @param array<array-key, string> $parameters
     */
    #[DataProvider('headers')]
    public function testCreateHeaderFromString(string $header, string $value, array $parameters): void
    {
        $actual = new Rfc9110ParameterizedHeaderFactory()->createHeaderFromString($header);

        Assert::same($actual->value, $value);
        Assert::same($actual->parameters, $parameters);
    }

    /**
     * @return iterable<non-empty-string, array{string, string, array<array-key, string>}>
     */
    public static function headers(): iterable
    {
        yield 'value only' => ['Text/HTML', 'text/html', []];
        yield 'empty' => ['', '', []];
        yield 'quoted parameter' => ['form-data; name="a"', 'form-data', ['name' => 'a']];
        yield 'plain parameter' => ['text/html; Charset=UTF-8 ; q=1', 'text/html', ['charset' => 'UTF-8', 'q' => '1']];
        yield 'empty quoted value' => ['form-data; name=""; x=1', 'form-data', ['name' => '', 'x' => '1']];
        yield 'separator inside the quotes' => ['form-data; name="a;b=c"; x=1', 'form-data', ['name' => 'a;b=c', 'x' => '1']];
        yield 'first of the repeated parameters' => ['form-data; name="a"; name="b"', 'form-data', ['name' => 'a']];
        yield 'text after the closing quote' => ['form-data; name="a"garbage; x=1', 'form-data', ['name' => 'a', 'x' => '1']];

        yield 'escaped quote' => ['form-data; name="a\\"b"; x=1', 'form-data', ['name' => 'a"b', 'x' => '1']];
        yield 'escaped quotes only' => ['form-data; name="\\"\\""', 'form-data', ['name' => '""']];
        yield 'escaped backslash' => ['form-data; name="a\\\\b"', 'form-data', ['name' => 'a\\b']];
        yield 'escaped backslash before the closing quote' => ['form-data; name="a\\\\"; x=1', 'form-data', ['name' => 'a\\', 'x' => '1']];
        yield 'escaped ordinary characters' => ['form-data; name="\\a\\0\\;"', 'form-data', ['name' => 'a0;']];
        yield 'escaped quote and separator' => ['form-data; name="a\\"; filename=\\"b"', 'form-data', ['name' => 'a"; filename="b']];
        yield 'backslash in the plain value' => ['form-data; name=a\\b', 'form-data', ['name' => 'a\\b']];
        yield 'percent-encoded characters are kept' => ['form-data; name="a%22b%0D%0A"', 'form-data', ['name' => 'a%22b%0D%0A']];

        yield 'unclosed quote' => ['form-data; x=1; name="a', 'form-data', ['x' => '1']];
        yield 'escaped closing quote' => ['form-data; x=1; name="a\\"', 'form-data', ['x' => '1']];
        yield 'backslash at the end' => ['form-data; x=1; name="a\\', 'form-data', ['x' => '1']];
        yield 'quote only' => ['form-data; name="', 'form-data', []];
    }

    public function testLongValueIsRead(): void
    {
        $value = \str_repeat('a\\"', 256 * 1024);

        $header = new Rfc9110ParameterizedHeaderFactory()
            ->createHeaderFromString('form-data; name="' . $value . '"; x=1');

        Assert::same($header->parameters, ['name' => \str_repeat('a"', 256 * 1024), 'x' => '1']);
    }
}
