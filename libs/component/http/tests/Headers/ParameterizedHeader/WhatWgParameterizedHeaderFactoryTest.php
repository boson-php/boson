<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests\Headers\ParameterizedHeader;

use Boson\Component\Http\Component\Headers\ParameterizedHeader\WhatWgParameterizedHeaderFactory;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Test;

#[Test]
final class WhatWgParameterizedHeaderFactoryTest
{
    /**
     * @param array<array-key, string> $parameters
     */
    #[DataProvider('headers')]
    public function testCreateHeaderFromString(string $header, string $value, array $parameters): void
    {
        $actual = new WhatWgParameterizedHeaderFactory()->createHeaderFromString($header);

        Assert::same($actual->value, $value);
        Assert::same($actual->parameters, $parameters);
    }

    /**
     * @return iterable<non-empty-string, array{string, string, array<array-key, string>}>
     */
    public static function headers(): iterable
    {
        yield 'value only' => ['form-data', 'form-data', []];
        yield 'empty' => ['', '', []];
        yield 'whitespaces only' => [" \t ", '', []];
        yield 'value in upper case' => ['Multipart/Form-Data', 'multipart/form-data', []];
        yield 'value with whitespaces' => [" form-data \t", 'form-data', []];
        yield 'value before a separator' => ['form-data;', 'form-data', []];
        yield 'parameters without value' => ['; name="a"', '', ['name' => 'a']];

        yield 'quoted parameter' => ['form-data; name="a"', 'form-data', ['name' => 'a']];
        yield 'plain parameter' => ['form-data; name=a', 'form-data', ['name' => 'a']];
        yield 'several parameters' => ['form-data; name="a"; filename=b.txt', 'form-data', ['name' => 'a', 'filename' => 'b.txt']];
        yield 'without whitespaces' => ['form-data;name="a";filename="b"', 'form-data', ['name' => 'a', 'filename' => 'b']];
        yield 'whitespaces around the name' => ['form-data ;  name  = "a"', 'form-data', ['name' => 'a']];
        yield 'whitespaces around the plain value' => ["form-data; name= \ta \t; x=1", 'form-data', ['name' => 'a', 'x' => '1']];
        yield 'name in upper case' => ['form-data; NAME="a"; FileName=b', 'form-data', ['name' => 'a', 'filename' => 'b']];
        yield 'value in mixed case' => ['form-data; name="MixedCase"; x=MixedCase', 'form-data', ['name' => 'MixedCase', 'x' => 'MixedCase']];
        yield 'extended name' => ["form-data; filename*=UTF-8''a.txt", 'form-data', ['filename*' => "UTF-8''a.txt"]];
        yield 'numeric name' => ['form-data; 5=five', 'form-data', [5 => 'five']];

        yield 'empty quoted value' => ['form-data; name=""', 'form-data', ['name' => '']];
        yield 'empty plain value' => ['form-data; name=; x=1', 'form-data', ['name' => '', 'x' => '1']];
        yield 'empty value at the end' => ['form-data; name=', 'form-data', ['name' => '']];
        yield 'whitespaces inside the quotes' => ['form-data; name="  a  "', 'form-data', ['name' => '  a  ']];
        yield 'separator inside the quotes' => ['form-data; name="a;b=c"; x=1', 'form-data', ['name' => 'a;b=c', 'x' => '1']];
        yield 'equals sign in the plain value' => ['form-data; name=a=b', 'form-data', ['name' => 'a=b']];
        yield 'parameter inside the quotes' => ['multipart/form-data; charset="boundary=x"; boundary=B', 'multipart/form-data', ['charset' => 'boundary=x', 'boundary' => 'B']];
        yield 'name ending with another name' => ['multipart/form-data; x-boundary=evil; boundary=B', 'multipart/form-data', ['x-boundary' => 'evil', 'boundary' => 'B']];

        yield 'backslash is not an escape character' => ['form-data; name="a\\b"', 'form-data', ['name' => 'a\\b']];
        yield 'backslash before the closing quote' => ['form-data; name="a\\"; filename="b.txt"', 'form-data', ['name' => 'a\\', 'filename' => 'b.txt']];
        yield 'percent-encoded quote and line breaks' => ['form-data; name="a%22b%0D%0Ac"', 'form-data', ['name' => "a\"b\r\nc"]];
        yield 'other percent-encoded characters' => ['form-data; name="a%20b%2522%0a"', 'form-data', ['name' => 'a%20b%2522%0a']];
        yield 'plain value is not decoded' => ['form-data; name=a%22b', 'form-data', ['name' => 'a%22b']];

        yield 'first of the repeated parameters' => ['form-data; name="a"; name="b"; NAME=c', 'form-data', ['name' => 'a']];
        yield 'parameter without the equals sign' => ['form-data; name; x=1', 'form-data', ['x' => '1']];
        yield 'parameter without the equals sign at the end' => ['form-data; x=1; name', 'form-data', ['x' => '1']];
        yield 'parameter without a name' => ['form-data; =a; ="b"; x=1', 'form-data', ['x' => '1']];
        yield 'repeated separators' => ['form-data;;; name="a";;', 'form-data', ['name' => 'a']];
        yield 'text after the closing quote' => ['form-data; name="a"garbage; x=1', 'form-data', ['name' => 'a', 'x' => '1']];
        yield 'unclosed quote' => ['form-data; name="a', 'form-data', []];
        yield 'unclosed quote after a parameter' => ['form-data; x=1; name="a; y=2', 'form-data', ['x' => '1']];
        yield 'quote only' => ['form-data; name="', 'form-data', []];
    }

    public function testStringableIsAccepted(): void
    {
        $header = new class implements \Stringable {
            public function __toString(): string
            {
                return 'form-data; name="a"';
            }
        };

        Assert::same(new WhatWgParameterizedHeaderFactory()->createHeaderFromString($header)->parameters, ['name' => 'a']);
    }

    /**
     * Regression: A long quoted value was not recognized at all.
     */
    public function testLongValueIsRead(): void
    {
        $value = \str_repeat('a', 1024 * 1024);

        $header = new WhatWgParameterizedHeaderFactory()
            ->createHeaderFromString('form-data; name="' . $value . '"; filename="' . $value . '"');

        Assert::same($header->parameters, ['name' => $value, 'filename' => $value]);
    }
}
