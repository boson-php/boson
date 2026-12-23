---
name: boson-psr-http-bridge
description: Converts HTTP messages between Boson and PSR-7 with boson-php/psr-http-bridge. Use when passing a Boson request to a PSR-15 handler or any PSR-7 framework (Slim, Mezzio, Yii, Spiral), turning a PSR-7 response into a Boson response, or when Boson\Bridge\Psr\Http\Psr7HttpAdapter appears.
---

# boson-psr-http-bridge

`boson-php/psr-http-bridge` contains `Psr7HttpAdapter`: it creates a PSR-7 server
request from a Boson request and a Boson response from a PSR-7 response. It only
converts messages, calling the handler is up to the application.

## Install

```bash
composer require boson-php/psr-http-bridge
```

Requires PHP 8.4+, `psr/http-message` 1 or 2 and `psr/http-factory` 1. A PSR-17
implementation is needed too, for example `nyholm/psr7`. The namespace is
`Boson\Bridge\Psr\Http`.

## Convert messages

The adapter needs a PSR-17 server request factory:

```php
use Boson\Bridge\Psr\Http\Psr7HttpAdapter;
use Nyholm\Psr7\Factory\Psr17Factory;

$adapter = new Psr7HttpAdapter(
    requestFactory: new Psr17Factory(),
);

$psrRequest = $adapter->createRequest($bosonRequest);   // ServerRequestInterface
$bosonResponse = $adapter->createResponse($psrResponse); // Boson response
```

The server request gets the method, the URL, the server parameters, the headers, the
query parameters and the parsed body (decoded form data).

The Boson response gets the body as a string, the status code and the headers.

## Handle Boson requests

The conversion happens in a listener of the `SchemeRequestReceived` event of the Boson
runtime (`boson-php/runtime`):

```php
use Boson\Application;
use Boson\ApplicationCreateInfo;
use Boson\WebView\Api\Schemes\Event\SchemeRequestReceived;

$app = new Application(new ApplicationCreateInfo(
    schemes: ['psr7'],
));

$app->on(function (SchemeRequestReceived $e) use ($adapter, $handler): void {
    $request = $adapter->createRequest($e->request);

    // $handler is a Psr\Http\Server\RequestHandlerInterface
    $e->response = $adapter->createResponse($handler->handle($request));
});

$app->webview->url = 'psr7://app';
```

Only the schemes listed in `ApplicationCreateInfo::$schemes` produce this event.

## Gotchas

- The raw body is not copied into the PSR-7 request: `getBody()` is whatever the factory
  created. Form data is available through `getParsedBody()`. Read `$e->request->body`
  when the raw body (JSON for example) is needed.
- Uploaded files, cookies and attributes are not filled in.
- `createResponse()` casts the whole PSR-7 body to a string, so a large or endless
  stream is read into memory.
- `createResponse()` expects a `Psr\Http\Message\ResponseInterface`. The type is checked
  only by an `assert()`, so with assertions disabled another object fails later with an
  `\Error`.
- The second and third constructor arguments are an optional
  `ServerGlobalsProviderInterface` and `BodyDecoderInterface`, see
  `boson-php/http-bridge`.
