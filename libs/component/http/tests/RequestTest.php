<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\HeadersMap;
use Boson\Component\Http\Component\Method;
use Boson\Component\Http\Exception\InvalidBodyException;
use Boson\Component\Http\Exception\InvalidMethodException;
use Boson\Component\Http\Request;
use Boson\Component\Uri\Factory\Rfc3986UriFactory;
use Boson\Component\Uri\Factory\WhatWgUrlFactory;
use Boson\Contracts\Http\Component\HeadersInterface;
use Boson\Contracts\Http\Component\MethodInterface;
use Boson\Contracts\Http\RequestInterface;
use Boson\Contracts\Uri\Factory\Exception\InvalidUriExceptionInterface;
use Boson\Contracts\Uri\Factory\UrlFactoryInterface;
use Boson\Contracts\Uri\UriInterface;
use Boson\Contracts\Uri\UrlInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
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

    public function testCreate(): void
    {
        $request = new Request(
            method: 'post',
            url: 'boson://app/api/users?page=2',
            headers: ['Content-Type' => 'application/json'],
            body: '{"name":"Boson"}',
        );

        Assert::same($request->method, Method::Post);
        Assert::same((string) $request->url, 'boson://app/api/users?page=2');
        Assert::same($request->url->scheme->toString(), 'boson');
        Assert::same($request->headers->first('content-type'), 'application/json');
        Assert::same($request->body, '{"name":"Boson"}');
    }

    public function testInvalidMethodIsRejected(): never
    {
        Expect::exception(InvalidMethodException::class);

        new Request('GET /');
    }

    /**
     * The target of the request is always an absolute URL.
     */
    #[DataSet(['/api/users'], 'relative')]
    #[DataSet(['api/users'], 'path')]
    #[DataSet([''], 'empty')]
    public function testRelativeUrlIsRejected(string $url): never
    {
        Expect::exception(InvalidUriExceptionInterface::class);

        new Request(url: $url);
    }

    public function testGivenUrlIsUsedAsIs(): void
    {
        $url = new WhatWgUrlFactory()->createUrlFromString('https://example.com/');

        Assert::same(new Request(url: $url)->url, $url);
    }

    /**
     * The URL passed as a string is created by the given factory.
     */
    public function testUrlFactoryIsUsed(): void
    {
        $factory = new class implements UrlFactoryInterface {
            /**
             * @var list<string>
             */
            public array $urls = [];

            public function createUrlFromString(\Stringable|string $url, \Stringable|string|null $base = null): UrlInterface
            {
                $this->urls[] = (string) $url;

                return new WhatWgUrlFactory()->createUrlFromString($url, $base);
            }
        };

        $request = new Request(url: 'https://example.com/', urlFactory: $factory)
            ->withUrl('https://example.com/api', $factory);

        Assert::same((string) $request->url, 'https://example.com/api');
        Assert::same($factory->urls, ['https://example.com/', 'https://example.com/api']);
    }

    public function testGivenHeadersAreUsedAsIs(): void
    {
        $headers = new HeadersMap(['X-Custom' => 'value']);

        Assert::same(new Request(headers: $headers)->headers, $headers);
    }

    public function testWithMethodsReturnModifiedCopy(): void
    {
        $original = new Request();

        $modified = $original
            ->withMethod('PUT')
            ->withUrl('https://example.com/api')
            ->withHeaders(['X-Custom' => 'value'])
            ->withBody('body');

        Assert::same($original->method, Method::Get);
        Assert::same((string) $original->url, 'about:blank');
        Assert::count($original->headers, 0);
        Assert::same($original->body, '');

        Assert::same($modified->method, Method::Put);
        Assert::same((string) $modified->url, 'https://example.com/api');
        Assert::same($modified->headers->first('x-custom'), 'value');
        Assert::same($modified->body, 'body');
    }

    public function testWithRelativeUrlIsRejected(): never
    {
        $request = new Request();

        Expect::exception(InvalidUriExceptionInterface::class);

        $request->withUrl('/api');
    }

    public function testHeaderMethodsReturnModifiedCopy(): void
    {
        $original = new Request(headers: ['X-Custom' => 'value', 'X-Other' => 'other']);

        $replaced = $original->withHeader('X-Custom', 'replaced');
        $added = $original->withAddedHeader('X-Custom', 'added');
        $removed = $original->withoutHeader('X-Other');

        Assert::same($original->headers->toArray(), ['x-custom' => ['value'], 'x-other' => ['other']]);
        Assert::same($replaced->headers->all('x-custom'), ['replaced']);
        Assert::same($added->headers->all('x-custom'), ['value', 'added']);
        Assert::false($removed->headers->has('x-other'));
        Assert::same($original->withoutHeader('X-Missing'), $original);
    }

    public function testFromReturnsSameInstance(): void
    {
        $request = new Request();

        Assert::same(Request::from($request), $request);
    }

    public function testFromAnotherImplementation(): void
    {
        $other = self::request(new WhatWgUrlFactory()->createUrlFromString('https://example.com/api'));

        $request = Request::from($other);

        Assert::same($request->method, Method::Put);
        Assert::same($request->url, $other->url);
        Assert::same($request->headers->all('set-cookie'), ['a=1', 'b=2']);
        Assert::same($request->body, 'body');
    }

    /**
     * The request with a relative target is not a complete request.
     */
    public function testFromRequestWithRelativeUrlIsRejected(): never
    {
        $other = self::request(new Rfc3986UriFactory()->createUriFromString('/api'));

        Expect::exception(InvalidUriExceptionInterface::class);

        Request::from($other);
    }

    /**
     * The body read on demand is a sequence of the string chunks, which
     * is not read by the request itself and is shared between its copies.
     */
    public function testBodyOfChunksIsNotRead(): void
    {
        $body = (static function (): \Generator {
            yield 'first';
            yield 'second';
        })();

        $request = new Request(Method::Put, 'boson://app/upload', body: $body)
            ->withMethod(Method::Post)
            ->withUrl('boson://app/files')
            ->withHeader('Content-Type', 'application/octet-stream');

        Assert::same($request->body, $body);
        Assert::same(\iterator_to_array($request->body, false), ['first', 'second']);
    }

    public function testWithBodyOfAnotherType(): void
    {
        $original = new Request(
            method: Method::Post,
            url: 'boson://app/api/users',
            headers: ['Content-Type' => 'application/json'],
            body: '{"name":"Boson"}',
        );

        $body = new \ArrayIterator(['{"name":', '"Boson"}']);
        $modified = $original->withBody($body);

        Assert::same($original->body, '{"name":"Boson"}');
        Assert::same($modified->body, $body);
        Assert::same($modified->method, Method::Post);
        Assert::same($modified->url, $original->url);
        Assert::same($modified->headers, $original->headers);
    }

    public function testBodyOfChunksList(): void
    {
        $request = new Request(body: ['{"name":', '"Boson"}']);

        Assert::same($request->body, ['{"name":', '"Boson"}']);
    }

    /**
     * The array with the keys is the data (like the decoded body), while
     * its values would be sent as the chunks of the body.
     */
    #[DataSet([['name' => 'Boson']], 'string keys')]
    #[DataSet([[1 => 'first', 2 => 'second']], 'non-sequential keys')]
    public function testBodyOfMapIsRejected(array $body): never
    {
        Expect::exception(InvalidBodyException::class)
            ->withMessageContaining('list');

        new Request(body: $body);
    }

    #[DataSet([42], 'integer')]
    #[DataSet([null], 'null')]
    #[DataSet([new \stdClass()], 'object')]
    public function testBodyOfUnsupportedTypeIsRejected(mixed $body): never
    {
        Expect::exception(\TypeError::class);

        new Request(body: $body);
    }

    /**
     * @return RequestInterface<string>
     */
    private static function request(UriInterface $url): RequestInterface
    {
        return new readonly class ($url) implements RequestInterface {
            public MethodInterface $method;
            public HeadersInterface $headers;
            public string $body;

            public function __construct(
                public UriInterface $url,
            ) {
                $this->method = Method::Put;
                $this->headers = new HeadersMap(['Set-Cookie' => ['a=1', 'b=2']]);
                $this->body = 'body';
            }
        };
    }
}
