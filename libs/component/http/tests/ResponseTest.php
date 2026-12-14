<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\HeadersMap;
use Boson\Component\Http\Component\StatusCode;
use Boson\Component\Http\Exception\InvalidBodyException;
use Boson\Component\Http\Exception\InvalidHeaderValueException;
use Boson\Component\Http\Exception\InvalidStatusCodeException;
use Boson\Component\Http\Response;
use Boson\Contracts\Http\Component\HeadersInterface;
use Boson\Contracts\Http\Component\StatusCodeInterface;
use Boson\Contracts\Http\ResponseInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class ResponseTest
{
    /**
     * The constructor does not add any headers.
     */
    public function testCreateEmpty(): void
    {
        $response = new Response();

        Assert::same($response->body, '');
        Assert::same($response->status, StatusCode::Ok);
        Assert::count($response->headers, 0);
    }

    public function testCreate(): void
    {
        $response = new Response(
            body: 'Not Found',
            status: 404,
            headers: ['Content-Length' => '9', 'Transfer-Encoding' => 'chunked'],
        );

        Assert::same($response->body, 'Not Found');
        Assert::same($response->status, StatusCode::NotFound);
        Assert::same($response->headers->toArray(), [
            'content-length' => ['9'],
            'transfer-encoding' => ['chunked'],
        ]);
    }

    public function testInvalidStatusIsRejected(): never
    {
        Expect::exception(InvalidStatusCodeException::class);

        new Response(status: 42);
    }

    /**
     * @param 'html'|'text'|'json' $factory
     * @param list<mixed> $arguments
     */
    #[DataSet(['html', ['<p>'], '<p>', 'text/html; charset=utf-8'], 'html')]
    #[DataSet(['text', ['text'], 'text', 'text/plain; charset=utf-8'], 'text')]
    #[DataSet(['json', [['key' => 'value']], '{"key":"value"}', 'application/json'], 'json')]
    #[DataSet(['json', [], 'null', 'application/json'], 'json null')]
    public function testNamedConstructorAddsContentType(
        string $factory,
        array $arguments,
        string $body,
        string $contentType,
    ): void {
        $response = Response::{$factory}(...$arguments);

        Assert::same($response->body, $body);
        Assert::same($response->status, StatusCode::Ok);
        Assert::same($response->headers->toArray(), ['content-type' => [$contentType]]);
    }

    /**
     * The defined content type is not replaced.
     */
    public function testNamedConstructorKeepsDefinedContentType(): void
    {
        $response = Response::json(
            data: ['key' => 'value'],
            status: StatusCode::Created,
            headers: ['Content-Type' => 'application/problem+json', 'X-Custom' => 'value'],
        );

        Assert::same($response->status, StatusCode::Created);
        Assert::same($response->headers->toArray(), [
            'content-type' => ['application/problem+json'],
            'x-custom' => ['value'],
        ]);
    }

    /**
     * The JSON is safe to be embedded into HTML by default.
     */
    public function testJsonIsHtmlSafe(): void
    {
        $response = Response::json(['html' => '<script>alert("xss")</script>']);

        Assert::same(
            $response->body,
            '{"html":"\\u003Cscript\\u003Ealert(\\u0022xss\\u0022)\\u003C\/script\\u003E"}',
        );
    }

    public function testJsonWithCustomFlags(): void
    {
        $response = Response::json(['key' => 'value'], flags: \JSON_PRETTY_PRINT);

        Assert::same($response->body, "{\n    \"key\": \"value\"\n}");
    }

    public function testInvalidJsonIsRejected(): never
    {
        Expect::exception(\JsonException::class);

        Response::json(\NAN);
    }

    public function testWithMethodsReturnModifiedCopy(): void
    {
        $original = new Response();

        $modified = $original
            ->withStatus(500)
            ->withHeaders(['X-Custom' => 'value'])
            ->withBody('body');

        Assert::same($original->status, StatusCode::Ok);
        Assert::count($original->headers, 0);
        Assert::same($original->body, '');

        Assert::same($modified->status, StatusCode::InternalServerError);
        Assert::same($modified->headers->first('x-custom'), 'value');
        Assert::same($modified->body, 'body');
    }

    public function testRedirect(): void
    {
        $response = Response::redirect('/login');

        Assert::same($response->status, StatusCode::Found);
        Assert::same($response->body, '');
        Assert::same($response->headers->toArray(), ['location' => ['/login']]);
    }

    public function testRedirectWithStatus(): void
    {
        $response = Response::redirect('https://example.com/', StatusCode::PermanentRedirect, ['X-Custom' => 'value']);

        Assert::same($response->status, StatusCode::PermanentRedirect);
        Assert::same($response->headers->first('location'), 'https://example.com/');
        Assert::same($response->headers->first('x-custom'), 'value');
    }

    /**
     * The line break in the URL allows to inject another header.
     */
    public function testRedirectWithHeaderInjectionIsRejected(): never
    {
        Expect::exception(InvalidHeaderValueException::class);

        Response::redirect("/login\r\nSet-Cookie: session=evil");
    }

    public function testRedirectWithEmptyUrlIsRejected(): never
    {
        Expect::exception(InvalidHeaderValueException::class);

        Response::redirect('');
    }

    #[DataSet([200], 'successful')]
    #[DataSet([404], 'client error')]
    public function testRedirectWithNonRedirectionStatusIsRejected(int $status): never
    {
        Expect::exception(InvalidStatusCodeException::class);

        Response::redirect('/login', $status);
    }

    /**
     * The header without values is not defined, so the
     * content type is added.
     */
    public function testEmptyContentTypeIsReplacedByDefault(): void
    {
        $response = Response::html('<p>', headers: ['Content-Type' => []]);

        Assert::same($response->headers->first('content-type'), 'text/html; charset=utf-8');
    }

    public function testHeaderMethodsReturnModifiedCopy(): void
    {
        $original = Response::html('<p>');

        $replaced = $original->withHeader('Content-Type', 'text/plain');
        $added = $original->withAddedHeader('Set-Cookie', 'a=1')->withAddedHeader('Set-Cookie', 'b=2');
        $removed = $original->withoutHeader('Content-Type');

        Assert::same($original->headers->first('content-type'), 'text/html; charset=utf-8');
        Assert::same($replaced->headers->first('content-type'), 'text/plain');
        Assert::same($added->headers->all('set-cookie'), ['a=1', 'b=2']);
        Assert::false($removed->headers->has('content-type'));
        Assert::same($original->withoutHeader('X-Missing'), $original);
    }

    public function testGivenHeadersAreUsedAsIs(): void
    {
        $headers = new HeadersMap(['X-Custom' => 'value']);

        Assert::same(new Response(headers: $headers)->headers, $headers);
    }

    public function testFromReturnsSameInstance(): void
    {
        $response = new Response();

        Assert::same(Response::from($response), $response);
    }

    public function testFromAnotherImplementation(): void
    {
        $other = new readonly class implements ResponseInterface {
            public StatusCodeInterface $status;
            public HeadersInterface $headers;
            public string $body;

            public function __construct()
            {
                $this->status = StatusCode::Accepted;
                $this->headers = new HeadersMap(['Set-Cookie' => ['a=1', 'b=2']]);
                $this->body = 'body';
            }
        };

        $response = Response::from($other);

        Assert::same($response->status, StatusCode::Accepted);
        Assert::same($response->headers->all('set-cookie'), ['a=1', 'b=2']);
        Assert::same($response->body, 'body');
    }

    /**
     * The body read on demand is a sequence of the string chunks,
     * which is not read by the response itself.
     */
    public function testBodyOfChunksIsNotRead(): void
    {
        $body = (static function (): \Generator {
            yield 'first';
            yield 'second';
        })();

        $response = new Response($body, StatusCode::PartialContent);

        Assert::same($response->body, $body);
        Assert::same($response->status, StatusCode::PartialContent);
        Assert::same(\iterator_to_array($response->body, false), ['first', 'second']);
    }

    /**
     * The response does not copy the body, so it is shared
     * between the copies of the response.
     */
    public function testBodyIsSharedBetweenCopies(): void
    {
        $body = new \ArrayIterator(['first', 'second']);

        $response = new Response($body)
            ->withStatus(StatusCode::PartialContent)
            ->withHeader('Content-Type', 'video/mp4')
            ->withoutHeader('X-Missing');

        Assert::same($response->body, $body);
    }

    public function testWithBodyOfAnotherType(): void
    {
        $original = Response::html('<h1>Hello</h1>', StatusCode::Created);

        $body = new \ArrayIterator(['<h1>', 'Hello', '</h1>']);
        $modified = $original->withBody($body);

        Assert::same($original->body, '<h1>Hello</h1>');
        Assert::same($modified->body, $body);
        Assert::same($modified->status, StatusCode::Created);
        Assert::same($modified->headers, $original->headers);
    }

    public function testStreamOfChunks(): void
    {
        $chunks = new \ArrayIterator(['first', 'second']);

        $response = Response::stream($chunks, StatusCode::PartialContent, ['Content-Type' => 'video/mp4']);

        Assert::same($response->body, $chunks);
        Assert::same($response->status, StatusCode::PartialContent);
        Assert::same($response->headers->first('content-type'), 'video/mp4');
        Assert::same(Response::stream(['first', 'second'])->body, ['first', 'second']);
    }

    /**
     * The function is not called until the body is read and is called
     * each time it is read, so the body may be read several times.
     */
    public function testStreamOfFunctionIsDeferredAndRereadable(): void
    {
        $calls = 0;

        $response = Response::stream(static function () use (&$calls): \Generator {
            ++$calls;

            yield 'first';
            yield 'second';
        });

        Assert::same($calls, 0);
        Assert::instanceOf($response->body, \Traversable::class);
        Assert::same(\iterator_to_array($response->body, false), ['first', 'second']);
        Assert::same(\iterator_to_array($response->body, false), ['first', 'second']);
        Assert::same($calls, 2);
    }

    /**
     * The function may return any sequence of the chunks,
     * like an array instead of a generator.
     */
    public function testStreamOfFunctionReturningList(): void
    {
        $response = Response::stream(static fn(): array => ['first', 'second']);

        Assert::same(\iterator_to_array($response->body, false), ['first', 'second']);
    }

    public function testStreamOfMapIsRejected(): never
    {
        Expect::exception(InvalidBodyException::class);

        Response::stream(['error' => 'Not Found']);
    }

    public function testBodyOfChunksList(): void
    {
        $response = new Response(['Hello', ' ', 'World']);

        Assert::same($response->body, ['Hello', ' ', 'World']);
        Assert::same($response->withBody([])->body, []);
    }

    /**
     * The array with the keys is the data that is not encoded (like the
     * forgotten {@see Response::json()}), while its values would be sent
     * as the chunks of the body.
     */
    #[DataSet([['error' => 'Not Found']], 'string keys')]
    #[DataSet([[1 => 'first', 2 => 'second']], 'non-sequential keys')]
    public function testBodyOfMapIsRejected(array $body): never
    {
        Expect::exception(InvalidBodyException::class)
            ->withMessageContaining('list');

        new Response($body);
    }

    public function testWithBodyOfMapIsRejected(): never
    {
        $response = new Response();

        Expect::exception(InvalidBodyException::class);

        $response->withBody(['error' => 'Not Found']);
    }

    #[DataSet([42], 'integer')]
    #[DataSet([null], 'null')]
    #[DataSet([new \stdClass()], 'object')]
    public function testBodyOfUnsupportedTypeIsRejected(mixed $body): never
    {
        Expect::exception(\TypeError::class);

        new Response($body);
    }
}
