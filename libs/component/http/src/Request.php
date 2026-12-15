<?php

declare(strict_types=1);

namespace Boson\Component\Http;

use Boson\Component\Http\Component\HeadersMap;
use Boson\Component\Http\Component\Method;
use Boson\Component\Http\Exception\InvalidBodyException;
use Boson\Component\Http\Exception\InvalidHeadersException;
use Boson\Component\Http\Exception\InvalidMethodException;
use Boson\Component\Uri\Factory\WhatWgUrlFactory;
use Boson\Contracts\Http\Component\MethodInterface;
use Boson\Contracts\Http\IncomingRequestInterface;
use Boson\Contracts\Http\RequestInterface;
use Boson\Contracts\Uri\Factory\Exception\InvalidUriExceptionInterface;
use Boson\Contracts\Uri\Factory\UrlFactoryInterface;
use Boson\Contracts\Uri\UrlInterface;

/**
 * An immutable HTTP request.
 *
 * ```
 * $request = new Request('POST', 'boson://app/api/users', [
 *     'Content-Type' => 'application/json',
 * ], '{"name":"Boson"}');
 *
 * $request = $request->withHeader('Authorization', 'Bearer token');
 * ```
 *
 * @phpstan-import-type HeadersListType from HeadersMap
 *
 * @template-covariant TBody of string|list<string>|\Traversable<mixed, string> = string
 *
 * @template-extends Message<TBody>
 * @template-implements IncomingRequestInterface<TBody>
 */
final readonly class Request extends Message implements IncomingRequestInterface
{
    public MethodInterface $method;

    public UrlInterface $url;

    /**
     * Declared again, otherwise PHPStan resolves the type from the
     * interface and loses the {@see HeadersMap} methods.
     *
     * @phpstan-ignore property.uninitializedReadonly (initialized by the parent constructor)
     */
    public HeadersMap $headers;

    /**
     * @param UrlInterface|\Stringable|string $url the absolute URL
     * @param HeadersListType $headers
     * @param TBody $body
     * @param UrlFactoryInterface|null $urlFactory the factory of the URL
     *        passed as a string
     *
     * @throws InvalidMethodException in case of the method is invalid
     * @throws InvalidUriExceptionInterface in case of the URL is invalid
     *         or is a relative reference
     * @throws InvalidHeadersException in case of the headers are invalid
     * @throws InvalidBodyException in case of the body is an array
     *         which is not a list of the chunks
     */
    public function __construct(
        MethodInterface|\Stringable|string $method = Method::Get,
        UrlInterface|\Stringable|string $url = 'about:blank',
        iterable $headers = [],
        string|iterable $body = '',
        ?UrlFactoryInterface $urlFactory = null,
    ) {
        parent::__construct($headers, $body);

        $this->method = Method::of($method);
        $this->url = self::createUrl($url, $urlFactory);
    }

    /**
     * Returns the given request as is, or creates it from another
     * implementation of the {@see RequestInterface}.
     *
     * @api
     *
     * @template TGivenBody of string|list<string>|\Traversable<mixed, string>
     *
     * @param RequestInterface<TGivenBody> $request
     * @param UrlFactoryInterface|null $urlFactory the factory of the URL
     *        of another implementation
     *
     * @return self<TGivenBody>
     * @throws InvalidUriExceptionInterface in case of the URL of the
     *         request is a relative reference
     */
    public static function from(RequestInterface $request, ?UrlFactoryInterface $urlFactory = null): self
    {
        if ($request instanceof self) {
            return $request;
        }

        return new self(
            method: $request->method,
            url: $request->url,
            headers: $request->headers,
            body: $request->body,
            urlFactory: $urlFactory,
        );
    }

    /**
     * @api
     *
     * @return self<TBody>
     * @throws InvalidMethodException in case of the method is invalid
     */
    public function withMethod(MethodInterface|\Stringable|string $method): self
    {
        return clone($this, ['method' => Method::of($method)]);
    }

    /**
     * @api
     *
     * @param UrlFactoryInterface|null $urlFactory the factory of the URL
     *        passed as a string
     *
     * @return self<TBody>
     * @throws InvalidUriExceptionInterface in case of the URL is invalid
     *         or is a relative reference
     */
    public function withUrl(UrlInterface|\Stringable|string $url, ?UrlFactoryInterface $urlFactory = null): self
    {
        return clone($this, ['url' => self::createUrl($url, $urlFactory)]);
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
        return new self(
            method: $this->method,
            url: $this->url,
            headers: $this->headers,
            body: $body,
        );
    }

    /**
     * @throws InvalidUriExceptionInterface in case of the URL is invalid
     *         or is a relative reference
     */
    private static function createUrl(UrlInterface|\Stringable|string $url, ?UrlFactoryInterface $urlFactory): UrlInterface
    {
        if ($url instanceof UrlInterface) {
            return $url;
        }

        $urlFactory ??= new WhatWgUrlFactory();

        return $urlFactory->createUrlFromString($url);
    }
}
