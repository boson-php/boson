<?php

declare(strict_types=1);

namespace Boson\Component\Http;

use Boson\Component\Http\Component\HeadersMap;
use Boson\Component\Http\Component\StatusCode;
use Boson\Component\Http\Exception\InvalidBodyException;
use Boson\Component\Http\Exception\InvalidHeadersException;
use Boson\Component\Http\Exception\InvalidHeaderValueException;
use Boson\Component\Http\Exception\InvalidStatusCodeException;
use Boson\Component\Http\Response\DeferredChunks;
use Boson\Contracts\Http\Component\StatusCodeInterface;
use Boson\Contracts\Http\ResponseInterface;

/**
 * An immutable HTTP response, the "with" methods return the modified copy.
 *
 * ```
 * $html = Response::html('<h1>Hello</h1>');
 * $json = Response::json(['error' => 'Not Found'], StatusCode::NotFound);
 * $redirect = Response::redirect('/login');
 *
 * $response = $html->withHeader('Cache-Control', 'no-cache');
 * ```
 *
 * The body is either a string or the string chunks: A list of them or
 * a sequence that is read on demand. The type of the body is specified
 * using the `TBody` template, which is a string by default:
 *
 * ```
 * // Response<string>
 * $response = new Response('Hello');
 *
 * // Response<list<string>>
 * $response = new Response(['Hello', ' ', 'World']);
 *
 * // Response<\Traversable<mixed, string>>
 * $response = Response::stream(function () {
 *     yield 'Hello';
 *     yield ' ';
 *     yield 'World';
 * });
 * ```
 *
 * The response does not copy the body, so the sequence of the chunks is
 * shared between the copies of the response. Note that the sequence that
 * cannot be rewound (like a {@see \Generator}) is read only once, while
 * the one created by the {@see Response::stream()} from a function may
 * be read several times.
 *
 * @phpstan-import-type HeadersListType from HeadersMap
 *
 * @template-covariant TBody of string|list<string>|\Traversable<mixed, string> = string
 *
 * @template-extends Message<TBody>
 * @template-implements ResponseInterface<TBody>
 */
final readonly class Response extends Message implements ResponseInterface
{
    /**
     * Encode <, >, ', &, and " characters in the JSON, making
     * it also safe to be embedded into HTML.
     */
    public const int DEFAULT_JSON_ENCODING_FLAGS = \JSON_HEX_TAG
        | \JSON_HEX_APOS
        | \JSON_HEX_AMP
        | \JSON_HEX_QUOT;

    public StatusCodeInterface $status;

    /**
     * The property is declared again, since otherwise PHPStan resolves
     * its type from the {@see ResponseInterface} instead of the parent
     * class and loses the {@see HeadersMap} methods.
     *
     * @phpstan-ignore property.uninitializedReadonly (initialized by the parent constructor)
     */
    public HeadersMap $headers;

    /**
     * @param TBody $body
     * @param HeadersListType $headers The header names and their
     *        values: A value or a list of the values
     *
     * @throws InvalidStatusCodeException in case of the status code is invalid
     * @throws InvalidHeadersException in case of the headers are invalid
     * @throws InvalidBodyException in case of the body is an array
     *         which is not a list of the chunks
     */
    public function __construct(
        string|iterable $body = '',
        StatusCodeInterface|int $status = StatusCode::Ok,
        iterable $headers = [],
    ) {
        parent::__construct($headers, $body);

        $this->status = StatusCode::of($status);
    }

    /**
     * Creates the HTML response, the "text/html" content type
     * is added in case of it is not defined.
     *
     * @api
     *
     * @param HeadersListType $headers
     *
     * @return self<string>
     * @throws InvalidStatusCodeException in case of the status code is invalid
     * @throws InvalidHeadersException in case of the headers are invalid
     */
    public static function html(
        string $body = '',
        StatusCodeInterface|int $status = StatusCode::Ok,
        iterable $headers = [],
    ): self {
        return new self($body, $status, $headers)
            ->withDefaultContentType('text/html; charset=utf-8');
    }

    /**
     * Creates the plain text response, the "text/plain" content
     * type is added in case of it is not defined.
     *
     * @api
     *
     * @param HeadersListType $headers
     *
     * @return self<string>
     * @throws InvalidStatusCodeException in case of the status code is invalid
     * @throws InvalidHeadersException in case of the headers are invalid
     */
    public static function text(
        string $body = '',
        StatusCodeInterface|int $status = StatusCode::Ok,
        iterable $headers = [],
    ): self {
        return new self($body, $status, $headers)
            ->withDefaultContentType('text/plain; charset=utf-8');
    }

    /**
     * Creates the JSON response from the data, the "application/json"
     * content type is added in case of it is not defined.
     *
     * The given flags replace the default ones instead of being added
     * to them, so keep the {@see Response::DEFAULT_JSON_ENCODING_FLAGS}
     * in case of the JSON may be embedded into HTML:
     *
     * ```
     * Response::json($data, flags: Response::DEFAULT_JSON_ENCODING_FLAGS | \JSON_PRETTY_PRINT);
     * ```
     *
     * @api
     *
     * @param HeadersListType $headers
     * @param int $flags The {@see json_encode()} flags
     *
     * @return self<string>
     * @throws \JsonException in case of the data cannot be encoded
     * @throws InvalidStatusCodeException in case of the status code is invalid
     * @throws InvalidHeadersException in case of the headers are invalid
     */
    public static function json(
        mixed $data = null,
        StatusCodeInterface|int $status = StatusCode::Ok,
        iterable $headers = [],
        int $flags = self::DEFAULT_JSON_ENCODING_FLAGS,
    ): self {
        $body = \json_encode($data, $flags | \JSON_THROW_ON_ERROR);

        return new self($body, $status, $headers)
            ->withDefaultContentType('application/json');
    }

    /**
     * Creates the response with the body read on demand: A sequence
     * of the string chunks, or a function that provides them.
     *
     * ```
     * $response = Response::stream(function () {
     *     $stream = fopen('/path/to/file.txt', 'rb');
     *
     *     while (!feof($stream)) {
     *         yield (string) fread($stream, 65536);
     *     }
     *
     *     fclose($stream);
     * });
     * ```
     *
     * The function is called each time the body is read, so (unlike
     * a {@see \Generator} passed as is) such a body may be read
     * several times.
     *
     * @api
     *
     * @param list<string>|\Traversable<mixed, string>|(\Closure(): iterable<mixed, string>) $chunks
     * @param HeadersListType $headers
     *
     * @return self<list<string>|\Traversable<mixed, string>>
     * @throws InvalidStatusCodeException in case of the status code is invalid
     * @throws InvalidHeadersException in case of the headers are invalid
     * @throws InvalidBodyException in case of the chunks are an array
     *         which is not a list
     */
    public static function stream(
        iterable|\Closure $chunks,
        StatusCodeInterface|int $status = StatusCode::Ok,
        iterable $headers = [],
    ): self {
        if ($chunks instanceof \Closure) {
            $chunks = new DeferredChunks($chunks);
        }

        return new self($chunks, $status, $headers);
    }

    /**
     * Creates the redirect response with the "Location" header.
     *
     * @api
     *
     * @link https://httpwg.org/specs/rfc9110.html#status.3xx
     *
     * @param HeadersListType $headers
     *
     * @return self<string>
     * @throws InvalidStatusCodeException in case of the status code is invalid
     *         or is not a redirection (3xx) one
     * @throws InvalidHeadersException in case of the URL is empty or contains
     *         the characters prohibited in the header value, or the headers
     *         are invalid
     */
    public static function redirect(
        \Stringable|string $url,
        StatusCodeInterface|int $status = StatusCode::Found,
        iterable $headers = [],
    ): self {
        $url = (string) $url;

        if ($url === '') {
            throw InvalidHeaderValueException::becauseHeaderValueIsEmpty('location');
        }

        $response = new self('', $status, $headers);

        if ($response->status->code < 300 || $response->status->code > 399) {
            throw InvalidStatusCodeException::becauseStatusCodeIsNotRedirection($response->status->code);
        }

        return $response->withHeader('location', $url);
    }

    /**
     * Returns the given response as is, or creates it from another
     * implementation of the {@see ResponseInterface}.
     *
     * @api
     *
     * @template TGivenBody of string|list<string>|\Traversable<mixed, string>
     *
     * @param ResponseInterface<TGivenBody> $response
     *
     * @return self<TGivenBody>
     */
    public static function from(ResponseInterface $response): self
    {
        if ($response instanceof self) {
            return $response;
        }

        return new self(
            body: $response->body,
            status: $response->status,
            headers: $response->headers,
        );
    }

    /**
     * @api
     *
     * @return self<TBody>
     * @throws InvalidStatusCodeException in case of the status code is invalid
     */
    public function withStatus(StatusCodeInterface|int $status): self
    {
        return clone($this, ['status' => StatusCode::of($status)]);
    }

    /**
     * Returns a copy with the given body, which may
     * be of a type other than the current one.
     *
     * @api
     *
     * @template TGivenBody of string|list<string>|\Traversable<mixed, string>
     *
     * @param TGivenBody $body
     *
     * @return self<TGivenBody>
     * @throws InvalidBodyException in case of the body is an array
     *         which is not a list of the chunks
     */
    public function withBody(string|iterable $body): self
    {
        return new self($body, $this->status, $this->headers);
    }

    /**
     * @param non-empty-string $contentType
     *
     * @return self<TBody>
     */
    private function withDefaultContentType(string $contentType): self
    {
        if ($this->headers->has('content-type')) {
            return $this;
        }

        return $this->withHeader('content-type', $contentType);
    }
}
