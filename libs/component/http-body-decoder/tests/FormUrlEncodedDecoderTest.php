<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests;

use Boson\Component\Http\Body\FormUrlEncodedDecoder;
use Boson\Component\Http\Request;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class FormUrlEncodedDecoderTest
{
    private FormUrlEncodedDecoder $decoder;

    #[BeforeTest]
    protected function setUp(): void
    {
        $this->decoder = new FormUrlEncodedDecoder();
    }

    public function testIsDecodableWithCorrectContentType(): void
    {
        $request = new Request(
            headers: ['content-type' => ['application/x-www-form-urlencoded']]
        );

        Assert::true($this->decoder->isDecodable($request));
    }

    public function testIsDecodableWithIncorrectContentType(): void
    {
        $request = new Request(
            headers: ['content-type' => ['application/json']]
        );

        Assert::false($this->decoder->isDecodable($request));
    }

    public function testIsDecodableWithMissingContentType(): void
    {
        $request = new Request();

        Assert::false($this->decoder->isDecodable($request));
    }

    public function testDecodeSimpleKeyValue(): void
    {
        $request = new Request(
            headers: ['content-type' => ['application/x-www-form-urlencoded']],
            body: 'key=value'
        );

        $result = $this->decoder->decode($request);

        Assert::same($result, ['key' => 'value']);
    }

    public function testDecodeMultipleKeyValues(): void
    {
        $request = new Request(
            headers: ['content-type' => ['application/x-www-form-urlencoded']],
            body: 'key1=value1&key2=value2'
        );

        $result = $this->decoder->decode($request);

        Assert::same($result, [
            'key1' => 'value1',
            'key2' => 'value2',
        ]);
    }

    public function testDecodeWithArrayNotation(): void
    {
        $request = new Request(
            headers: ['content-type' => ['application/x-www-form-urlencoded']],
            body: 'items[]=1&items[]=2&items[]=3'
        );

        $result = $this->decoder->decode($request);

        Assert::same($result, [
            'items' => ['1', '2', '3'],
        ]);
    }

    public function testDecodeWithNestedArrays(): void
    {
        $request = new Request(
            headers: ['content-type' => ['application/x-www-form-urlencoded']],
            body: 'user[name]=John&user[age]=30'
        );

        $result = $this->decoder->decode($request);

        Assert::same($result, [
            'user' => [
                'name' => 'John',
                'age' => '30',
            ],
        ]);
    }

    public function testDecodeWithUrlEncodedValues(): void
    {
        $request = new Request(
            headers: ['content-type' => ['application/x-www-form-urlencoded']],
            body: 'message=Hello%20World%21'
        );

        $result = $this->decoder->decode($request);

        Assert::same($result, ['message' => 'Hello World!']);
    }

    public function testDecodeWithEmptyValue(): void
    {
        $request = new Request(
            headers: ['content-type' => ['application/x-www-form-urlencoded']],
            body: 'key='
        );

        $result = $this->decoder->decode($request);

        Assert::same($result, ['key' => '']);
    }

    public function testDecodeWithEmptyBody(): void
    {
        $request = new Request(
            headers: ['content-type' => ['application/x-www-form-urlencoded']],
            body: ''
        );

        $result = $this->decoder->decode($request);

        Assert::same($result, []);
    }
}
