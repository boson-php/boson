---
name: boson-symfony-http-bridge
description: Converts HTTP messages between Boson and Symfony HttpFoundation with boson-php/symfony-http-bridge. Use when passing a Boson request to a Symfony HttpKernel by hand, turning a Symfony Response into a Boson response, handling Boson scheme requests with symfony/http-foundation outside of the full Symfony bundle, or when Boson\Bridge\Symfony\Http\SymfonyHttpAdapter appears.
---

# boson-symfony-http-bridge

`boson-php/symfony-http-bridge` contains `SymfonyHttpAdapter`: it creates a Symfony
`Request` from a Boson request and a Boson response from a Symfony `Response`. It only
converts messages. For a complete Symfony application use `boson-php/symfony-bundle`,
which wires this adapter by itself.

## Install

```bash
composer require boson-php/symfony-http-bridge
```

Requires PHP 8.4+ and `symfony/http-foundation` 6.4, 7 or 8. The namespace is
`Boson\Bridge\Symfony\Http`.

## Convert messages

```php
use Boson\Bridge\Symfony\Http\SymfonyHttpAdapter;

$adapter = new SymfonyHttpAdapter();

$symfonyRequest = $adapter->createRequest($bosonRequest);   // Symfony Request
$bosonResponse = $adapter->createResponse($symfonyResponse); // Boson response
```

The Symfony request gets the URL, the method, the query parameters, the server
parameters, the raw body as content, and the decoded form body in `$request->request`.

The Boson response gets the content, the status code and all headers of the Symfony
response.

## Handle Boson requests with a kernel

The conversion happens in a listener of the `SchemeRequestReceived` event of the Boson
runtime (`boson-php/runtime`):

```php
use Boson\Application;
use Boson\ApplicationCreateInfo;
use Boson\Bridge\Symfony\Http\SymfonyHttpAdapter;
use Boson\WebView\Api\Schemes\Event\SchemeRequestReceived;

$app = new Application(new ApplicationCreateInfo(
    schemes: ['symfony'],
));

$adapter = new SymfonyHttpAdapter();

$app->on(function (SchemeRequestReceived $e) use ($adapter, $kernel): void {
    $request = $adapter->createRequest($e->request);
    $response = $kernel->handle($request);

    $e->response = $adapter->createResponse($response);

    $kernel->terminate($request, $response);
});

$app->webview->url = 'symfony://app';
```

Only the schemes listed in `ApplicationCreateInfo::$schemes` produce this event.

## Gotchas

- `createRequest()` returns a `SymfonyPatchedRequest`, a subclass of the Symfony
  `Request` whose `getScheme()` returns the real scheme of the URL (`symfony`, `boson`),
  in lowercase.
- `createResponse()` reads the body with `getContent()`. A response that produces its
  body only while being sent (`StreamedResponse`, `BinaryFileResponse`) gives an empty
  body.
- `createResponse()` expects a Symfony `Response`. The type is checked only by an
  `assert()`, so with assertions disabled another object fails later with an `\Error`.
- Uploaded files and cookies are not filled in separately: `$request->files` and
  `$request->cookies` are empty.
- The constructor accepts a custom `ServerGlobalsProviderInterface` and
  `BodyDecoderInterface` (both optional), see `boson-php/http-bridge`.
- The adapter does not call the kernel and does not serve static files. Add
  `boson-php/http-static-provider` for files.
