<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\StatusCode;
use Boson\Component\Http\Response;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ResponseTest
{
    public function testCreateEmpty(): void
    {
        $response = new Response();

        Assert::same($response->body, '');
        Assert::count($response->headers, 1);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'text/html; charset=utf-8');
        Assert::same($response->status, StatusCode::Ok);
    }

    public function testCreateWithCustomBody(): void
    {
        $response = new Response('Hello World');

        Assert::same($response->body, 'Hello World');
        Assert::count($response->headers, 1);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'text/html; charset=utf-8');
        Assert::same($response->status, StatusCode::Ok);
    }

    public function testCreateWithCustomHeaders(): void
    {
        $response = new Response(
            body: 'Hello World',
            headers: [
                'Content-Type' => 'application/json',
                'X-Custom' => 'value',
            ],
        );

        Assert::same($response->body, 'Hello World');
        Assert::count($response->headers, 2);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'application/json');
        Assert::true($response->headers->has('x-custom'));
        Assert::same($response->headers->first('x-custom'), 'value');
        Assert::same($response->status, StatusCode::Ok);
    }

    public function testCreateWithCustomStatus(): void
    {
        $response = new Response(
            body: 'Not Found',
            status: 404,
        );

        Assert::same($response->body, 'Not Found');
        Assert::count($response->headers, 1);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'text/html; charset=utf-8');
        Assert::same($response->status, StatusCode::NotFound);
    }

    public function testModifyBody(): void
    {
        $response = new Response('Hello');
        $response->body = 'World';

        Assert::same($response->body, 'World');
    }

    public function testModifyHeaders(): void
    {
        $response = new Response();
        $response->headers->set('X-Custom', 'value');

        Assert::true($response->headers->has('x-custom'));
        Assert::same($response->headers->first('x-custom'), 'value');
    }

    public function testModifyStatus(): void
    {
        $response = new Response();
        $response->status = 500;

        Assert::same($response->status, StatusCode::InternalServerError);
    }

    public function testRemoveContentLengthWhenTransferEncodingPresent(): void
    {
        $response = new Response(
            headers: [
                'Content-Length' => '123',
                'Transfer-Encoding' => 'chunked',
            ],
        );

        Assert::false($response->headers->has('content-length'));
        Assert::true($response->headers->has('transfer-encoding'));
        Assert::same($response->headers->first('transfer-encoding'), 'chunked');
    }

    public function testKeepContentLengthWhenNoTransferEncoding(): void
    {
        $response = new Response(
            headers: [
                'Content-Length' => '123',
            ],
        );

        Assert::true($response->headers->has('content-length'));
        Assert::same($response->headers->first('content-length'), '123');
    }
}
