<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests\Headers\ParameterizedHeader;

use Boson\Component\Http\Component\Headers\ParameterizedHeader;
use Boson\Component\Http\Component\Headers\ParameterizedHeader\ParameterizedHeaderReader;
use Boson\Component\Http\Component\Headers\ParameterizedHeader\WhatWgParameterizedHeaderFactory;
use Boson\Component\Http\Component\HeadersMap;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ParameterizedHeaderReaderTest
{
    public function testHeaderIsRead(): void
    {
        $header = new ParameterizedHeaderReader('content-type')
            ->read(new HeadersMap(['content-type' => 'Text/HTML; charset=utf-8']));

        Assert::instanceOf($header, ParameterizedHeader::class);
        Assert::same($header->value, 'text/html');
        Assert::same($header->parameters, ['charset' => 'utf-8']);
    }

    public function testNameIsCaseInsensitive(): void
    {
        $header = new ParameterizedHeaderReader('Content-Type')
            ->read(new HeadersMap(['content-type' => 'text/html']));

        Assert::same($header?->value, 'text/html');
    }

    public function testMissingHeaderIsNull(): void
    {
        $header = new ParameterizedHeaderReader('content-type')
            ->read(new HeadersMap(['accept' => 'text/html']));

        Assert::null($header);
    }

    public function testInvalidNameIsNull(): void
    {
        Assert::null(new ParameterizedHeaderReader('')->read(new HeadersMap()));
    }

    public function testFirstValueIsUsed(): void
    {
        $header = new ParameterizedHeaderReader('content-type')
            ->read(new HeadersMap(['content-type' => ['text/html', 'text/plain']]));

        Assert::same($header?->value, 'text/html');
    }

    public function testResultDoesNotDependOnTypeOfStoredValue(): void
    {
        $value = new class implements \Stringable {
            public function __toString(): string
            {
                return 'text/html; charset=utf-8';
            }
        };

        $header = new ParameterizedHeaderReader('content-type')
            ->read(new HeadersMap(['content-type' => $value]));

        Assert::instanceOf($header, ParameterizedHeader::class);
        Assert::same($header->parameters, ['charset' => 'utf-8']);
    }

    public function testQuotedValueIsDecodedByRfc9110ByDefault(): void
    {
        $header = new ParameterizedHeaderReader('content-disposition')
            ->read(new HeadersMap(['content-disposition' => 'form-data; name="a\\"b"']));

        Assert::same($header?->parameters, ['name' => 'a"b']);
    }

    public function testGivenFactoryIsUsed(): void
    {
        $reader = new ParameterizedHeaderReader(
            name: 'content-disposition',
            factory: new WhatWgParameterizedHeaderFactory(),
        );

        $header = $reader->read(new HeadersMap(['content-disposition' => 'form-data; name="a%22b"']));

        Assert::same($header?->parameters, ['name' => 'a"b']);
    }
}
