<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\StatusCode;
use Boson\Component\Http\JsonResponse;
use Testo\Assert;
use Testo\Assert\ExpectException;
use Testo\Test;

#[Test]
final class JsonResponseTest
{
    public function testCreateEmpty(): void
    {
        $response = new JsonResponse();

        Assert::same($response->body, 'null');
        Assert::count($response->headers, 1);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'application/json');
        Assert::same($response->status, StatusCode::Ok);
    }

    public function testCreateWithSimpleData(): void
    {
        $response = new JsonResponse(['key' => 'value']);

        Assert::same($response->body, '{"key":"value"}');
        Assert::count($response->headers, 1);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'application/json');
        Assert::same($response->status, StatusCode::Ok);
    }

    public function testCreateWithComplexData(): void
    {
        $data = [
            'string' => 'value',
            'number' => 42,
            'boolean' => true,
            'null' => null,
            'array' => [1, 2, 3],
            'object' => ['nested' => 'value'],
        ];

        $response = new JsonResponse($data);

        Assert::same($response->body, '{"string":"value","number":42,"boolean":true,"null":null,"array":[1,2,3],"object":{"nested":"value"}}');
        Assert::count($response->headers, 1);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'application/json');
        Assert::same($response->status, StatusCode::Ok);
    }

    public function testCreateWithCustomHeaders(): void
    {
        $response = new JsonResponse(
            data: ['key' => 'value'],
            headers: [
                'X-Custom' => 'value',
            ],
        );

        Assert::same($response->body, '{"key":"value"}');
        Assert::count($response->headers, 2);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'application/json');
        Assert::true($response->headers->has('x-custom'));
        Assert::same($response->headers->first('x-custom'), 'value');
        Assert::same($response->status, StatusCode::Ok);
    }

    public function testCreateWithCustomStatus(): void
    {
        $response = new JsonResponse(
            data: ['error' => 'Not Found'],
            status: 404,
        );

        Assert::same($response->body, '{"error":"Not Found"}');
        Assert::count($response->headers, 1);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'application/json');
        Assert::same($response->status, StatusCode::NotFound);
    }

    public function testCreateWithCustomJsonEncodingFlags(): void
    {
        $response = new JsonResponse(
            data: ['key' => 'value'],
            jsonEncodingFlags: \JSON_PRETTY_PRINT,
        );

        Assert::same($response->body, "{\n    \"key\": \"value\"\n}");
        Assert::count($response->headers, 1);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'application/json');
        Assert::same($response->status, StatusCode::Ok);
    }

    public function testCreateWithHtmlSafeEncoding(): void
    {
        $response = new JsonResponse(
            data: ['html' => '<script>alert("xss")</script>'],
        );

        Assert::same($response->body, '{"html":"\u003Cscript\u003Ealert(\u0022xss\u0022)\u003C\/script\u003E"}');
        Assert::count($response->headers, 1);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'application/json');
        Assert::same($response->status, StatusCode::Ok);
    }

    public function testCreateWithExistingContentType(): void
    {
        $response = new JsonResponse(
            data: ['key' => 'value'],
            headers: [
                'Content-Type' => 'application/json; charset=utf-8',
            ],
        );

        Assert::same($response->body, '{"key":"value"}');
        Assert::count($response->headers, 1);
        Assert::true($response->headers->has('content-type'));
        Assert::same($response->headers->first('content-type'), 'application/json; charset=utf-8');
        Assert::same($response->status, StatusCode::Ok);
    }

    #[ExpectException(\JsonException::class)]
    public function testCreateWithInvalidJsonData(): void
    {
        new JsonResponse(\fopen('php://memory', 'r'));
    }
}
