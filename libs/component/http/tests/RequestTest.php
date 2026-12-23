<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\Method;
use Boson\Component\Http\Request;
use Testo\Assert;
use Testo\Test;

#[Test]
final class RequestTest
{
    public function testCreateEmpty(): void
    {
        $request = new Request();

        Assert::same($request->method, Method::Get);
        Assert::same((string) $request->url, 'about:blank');
        Assert::count($request->headers, 0);
        Assert::same($request->body, '');
    }

    public function testCreateWithCustomMethod(): void
    {
        $request = new Request('POST');

        Assert::same($request->method, Method::Post);
        Assert::same((string) $request->url, 'about:blank');
        Assert::count($request->headers, 0);
        Assert::same($request->body, '');
    }

    public function testCreateWithCustomUrl(): void
    {
        $request = new Request(
            method: 'GET',
            url: 'https://example.com/api',
        );

        Assert::same($request->method, Method::Get);
        Assert::same((string) $request->url, 'https://example.com/api');
        Assert::count($request->headers, 0);
        Assert::same($request->body, '');
    }

    public function testCreateWithCustomHeaders(): void
    {
        $request = new Request(
            method: 'GET',
            url: '/',
            headers: [
                'Content-Type' => 'application/json',
                'X-Custom' => 'value',
            ],
        );

        Assert::same($request->method, Method::Get);
        Assert::same((string) $request->url, '/');
        Assert::count($request->headers, 2);
        Assert::true($request->headers->has('content-type'));
        Assert::same($request->headers->first('content-type'), 'application/json');
        Assert::true($request->headers->has('x-custom'));
        Assert::same($request->headers->first('x-custom'), 'value');
        Assert::same($request->body, '');
    }

    public function testCreateWithCustomBody(): void
    {
        $request = new Request(
            method: 'POST',
            url: '/',
            headers: [],
            body: '{"key": "value"}',
        );

        Assert::same($request->method, Method::Post);
        Assert::same((string) $request->url, '/');
        Assert::count($request->headers, 0);
        Assert::same($request->body, '{"key": "value"}');
    }

    public function testCreateFromRequest(): void
    {
        $original = new Request(
            method: 'POST',
            url: 'https://example.com/api',
            headers: [
                'Content-Type' => 'application/json',
            ],
            body: '{"key": "value"}',
        );

        $request = Request::createFromRequest($original);

        Assert::same($request->method, Method::Post);
        Assert::same((string) $request->url, 'https://example.com/api');
        Assert::count($request->headers, 1);
        Assert::true($request->headers->has('content-type'));
        Assert::same($request->headers->first('content-type'), 'application/json');
        Assert::same($request->body, '{"key": "value"}');
    }

    public function testCreateFromRequestWithCloning(): void
    {
        $original = new Request(
            method: 'POST',
            url: 'https://example.com/api',
            headers: [
                'Content-Type' => 'application/json',
            ],
            body: '{"key": "value"}',
        );

        $request = Request::createFromRequest($original);

        Assert::notSame($request->headers, $original->headers);
    }

    public function testMethodCaseInsensitivity(): void
    {
        $request = new Request('post');

        Assert::same($request->method, Method::Post);
    }
}
