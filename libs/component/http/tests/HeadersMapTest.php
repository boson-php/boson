<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\HeadersMap;
use Testo\Assert;
use Testo\Test;

#[Test]
final class HeadersMapTest
{
    public function testCreateEmpty(): void
    {
        $headers = new HeadersMap();

        Assert::count($headers, 0);
        Assert::false($headers->has('Content-Type'));
    }

    public function testCreateFromArray(): void
    {
        $headers = new HeadersMap([
            'Content-Type' => 'application/json',
            'X-Custom-Header' => ['value1', 'value2'],
        ]);

        Assert::true($headers->has('content-type'));
        Assert::true($headers->has('x-custom-header'));
        Assert::same($headers->first('Content-Type'), 'application/json');
        Assert::same($headers->all('X-Custom-Header'), ['value1', 'value2']);
    }

    public function testCreateFromHeadersMap(): void
    {
        $original = new HeadersMap([
            'Content-Type' => 'application/json',
        ]);

        $headers = HeadersMap::createFromHeaders($original);

        Assert::true($headers->has('content-type'));
        Assert::same($headers->first('Content-Type'), 'application/json');
    }

    public function testFirstHeader(): void
    {
        $headers = new HeadersMap([
            'X-Custom' => ['value1', 'value2'],
        ]);

        Assert::same($headers->first('X-Custom'), 'value1');
        Assert::null($headers->first('Non-Existent'));
        Assert::same($headers->first('Non-Existent', 'default'), 'default');
    }

    public function testAllHeaders(): void
    {
        $headers = new HeadersMap([
            'X-Custom' => ['value1', 'value2'],
        ]);

        Assert::same($headers->all('X-Custom'), ['value1', 'value2']);
        Assert::same($headers->all('Non-Existent'), []);
    }

    public function testContainsHeader(): void
    {
        $headers = new HeadersMap([
            'X-Custom' => ['value1', 'value2'],
        ]);

        Assert::true($headers->contains('X-Custom', 'value1'));
        Assert::true($headers->contains('x-custom', 'value2'));
        Assert::false($headers->contains('X-Custom', 'value3'));
        Assert::false($headers->contains('Non-Existent', 'value'));
    }

    public function testHeadersIteration(): void
    {
        $expected = [
            'content-type' => 'application/json',
            'x-custom' => 'value2',
        ];

        $headers = new HeadersMap([
            'Content-Type' => 'application/json',
            'X-Custom' => ['value1', 'value2'],
        ]);

        $actual = [];
        foreach ($headers as $name => $value) {
            $actual[$name] = $value;
        }

        Assert::same($actual, $expected);
    }

    public function testHeadersCount(): void
    {
        $headers = new HeadersMap([
            'Content-Type' => 'application/json',
            'X-Custom' => ['value1', 'value2'],
        ]);

        Assert::count($headers, 2);
    }

    public function testHeaderNameFormatting(): void
    {
        $headers = new HeadersMap([
            'CONTENT-TYPE' => 'application/json',
            'X-Custom-Header' => 'value',
        ]);

        Assert::true($headers->has('content-type'));
        Assert::true($headers->has('x-custom-header'));
        Assert::true($headers->has('Content-Type'));
        Assert::true($headers->has('X-CUSTOM-HEADER'));
    }
}
