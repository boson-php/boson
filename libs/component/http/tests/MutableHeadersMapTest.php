<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\MutableHeadersMap;
use Testo\Assert;
use Testo\Test;

#[Test]
final class MutableHeadersMapTest
{
    public function testSetHeader(): void
    {
        $headers = new MutableHeadersMap();

        $headers->set('Content-Type', 'application/json');

        Assert::true($headers->has('content-type'));
        Assert::same($headers->first('Content-Type'), 'application/json');
        Assert::count($headers, 1);
    }

    public function testSetHeaderOverwritesExisting(): void
    {
        $headers = new MutableHeadersMap();

        $headers->set('Content-Type', 'text/plain');
        $headers->set('Content-Type', 'application/json');

        Assert::true($headers->has('content-type'));
        Assert::same($headers->first('Content-Type'), 'application/json');
        Assert::count($headers, 1);
    }

    public function testAddHeader(): void
    {
        $headers = new MutableHeadersMap();

        $headers->add('X-Custom', 'value1');
        $headers->add('X-Custom', 'value2');

        Assert::true($headers->has('x-custom'));
        Assert::same($headers->all('X-Custom'), ['value1', 'value2']);
        Assert::count($headers, 1);
    }

    public function testRemoveHeader(): void
    {
        $headers = new MutableHeadersMap();

        $headers->set('Content-Type', 'application/json');
        $headers->set('X-Custom', 'value');

        $headers->remove('content-type');

        Assert::false($headers->has('Content-Type'));
        Assert::true($headers->has('X-Custom'));
        Assert::count($headers, 1);
    }

    public function testRemoveAllHeaders(): void
    {
        $headers = new MutableHeadersMap();

        $headers->set('Content-Type', 'application/json');
        $headers->set('X-Custom', 'value');

        $headers->removeAll();

        Assert::false($headers->has('Content-Type'));
        Assert::false($headers->has('X-Custom'));
        Assert::count($headers, 0);
    }

    public function testCreateFromIterable(): void
    {
        $headers = new MutableHeadersMap([
            'Content-Type' => 'application/json',
            'X-Custom-Header' => ['value1', 'value2'],
        ]);

        Assert::true($headers->has('content-type'));
        Assert::true($headers->has('x-custom-header'));
        Assert::same($headers->first('Content-Type'), 'application/json');
        Assert::same($headers->all('X-Custom-Header'), ['value1', 'value2']);
        Assert::count($headers, 2);
    }

    public function testCreateFromHeadersMap(): void
    {
        $original = new MutableHeadersMap([
            'Content-Type' => 'application/json',
        ]);

        $headers = MutableHeadersMap::createFromHeaders($original);

        Assert::true($headers->has('content-type'));
        Assert::same($headers->first('Content-Type'), 'application/json');
        Assert::count($headers, 1);
    }

    public function testHeaderNameFormatting(): void
    {
        $headers = new MutableHeadersMap();

        $headers->set('CONTENT-TYPE', 'application/json');
        $headers->set('X-Custom-Header', 'value');

        Assert::true($headers->has('content-type'));
        Assert::true($headers->has('x-custom-header'));
        Assert::true($headers->has('Content-Type'));
        Assert::true($headers->has('X-CUSTOM-HEADER'));
    }

    public function testHeadersIteration(): void
    {
        $expected = [
            'content-type' => 'application/json',
            'x-custom' => 'value2',
        ];

        $headers = new MutableHeadersMap([
            'Content-Type' => 'application/json',
            'X-Custom' => ['value1', 'value2'],
        ]);

        $actual = [];
        foreach ($headers as $name => $value) {
            $actual[$name] = $value;
        }

        Assert::same($actual, $expected);
    }
}
