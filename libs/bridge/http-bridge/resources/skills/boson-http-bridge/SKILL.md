---
name: boson-http-bridge
description: Base contracts of boson-php/http-bridge for converting a Boson HTTP request into a framework request and a framework response back into a Boson response. Use when writing an HTTP adapter for a framework that has no ready bridge, when type-hinting an adapter, or when Boson\Bridge\Http\HttpAdapter, RequestAdapterInterface or ResponseAdapterInterface appear.
---

# boson-http-bridge

`boson-php/http-bridge` is the common base of the HTTP bridges. It contains two
interfaces and the abstract `HttpAdapter` class, and no ready adapter. For an existing
framework take `boson-php/symfony-http-bridge`, `boson-php/laravel-http-bridge` or
`boson-php/psr-http-bridge` instead.

## Install

```bash
composer require boson-php/http-bridge
```

Requires PHP 8.4+. The namespace is `Boson\Bridge\Http`.

## Contracts

An adapter works in two directions:

- `RequestAdapterInterface::createRequest(RequestInterface $request): object` turns a
  Boson request (`Boson\Contracts\Http\RequestInterface`) into a framework request.
- `ResponseAdapterInterface::createResponse(object $response): ResponseInterface` turns
  a framework response into a Boson response (`Boson\Contracts\Http\ResponseInterface`).

## Write an adapter

Extend `HttpAdapter` and implement both methods. The base class gives three protected
helpers that prepare the data a framework usually expects:

```php
use Boson\Bridge\Http\HttpAdapter;
use Boson\Component\Http\Response;
use Boson\Contracts\Http\RequestInterface;
use Boson\Contracts\Http\ResponseInterface;

/**
 * @template-extends HttpAdapter<MyRequest, MyResponse>
 */
final readonly class MyHttpAdapter extends HttpAdapter
{
    public function createRequest(RequestInterface $request): MyRequest
    {
        return new MyRequest(
            method: (string) $request->method,
            uri: (string) $request->url,
            query: $this->getQueryParameters($request),  // like $_GET
            post: $this->getDecodedBody($request),       // like $_POST
            server: $this->getServerParameters($request), // like $_SERVER
        );
    }

    public function createResponse(object $response): ResponseInterface
    {
        return new Response(
            body: $response->body,
            status: $response->status,
            headers: $response->headers,
        );
    }
}
```

`Response` in the example comes from `boson-php/http`, which is not a direct dependency
of this package. Require it in the adapter package.

## Use an adapter

An adapter is called from a listener of the request event of the Boson runtime
(`boson-php/runtime`):

```php
use Boson\WebView\Api\Schemes\Event\SchemeRequestReceived;

$app->on(function (SchemeRequestReceived $e) use ($adapter, $kernel): void {
    $request = $adapter->createRequest($e->request);

    $e->response = $adapter->createResponse($kernel->handle($request));
});
```

## Gotchas

- `HttpAdapter` is an `abstract readonly class`, so a subclass must be `readonly` too.
- The constructor is `(?ServerGlobalsProviderInterface $server = null, ?BodyDecoderInterface $body = null)`.
  Without arguments it reads the server parameters with the providers of
  `boson-php/globals-provider` and decodes `application/x-www-form-urlencoded` and
  `multipart/form-data` bodies with `boson-php/http-body-decoder`. A subclass with its
  own constructor must call `parent::__construct($server, $body)`.
- The helpers are `protected`, they are not available on an adapter from the outside.
- The generic parameters are `HttpAdapter<TRequest, TResponse>`: the first is what
  `createRequest()` returns, the second is what `createResponse()` accepts.
