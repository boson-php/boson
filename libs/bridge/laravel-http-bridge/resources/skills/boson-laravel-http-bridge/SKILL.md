---
name: boson-laravel-http-bridge
description: Converts HTTP messages between Boson and Laravel with boson-php/laravel-http-bridge. Use when turning a Boson request into an Illuminate\Http\Request, turning a Laravel response into a Boson response, wiring Boson scheme requests to a Laravel kernel or an Octane worker by hand, or when Boson\Bridge\Laravel\Http\LaravelHttpAdapter appears.
---

# boson-laravel-http-bridge

`boson-php/laravel-http-bridge` contains `LaravelHttpAdapter`: it creates a Laravel
request from a Boson request and a Boson response from a Laravel response. It only
converts messages. The ready integration with a Laravel application is
`boson-php/laravel-provider`, which uses this adapter.

## Install

```bash
composer require boson-php/laravel-http-bridge
```

Requires PHP 8.4+ and `illuminate/http` 12. The namespace is `Boson\Bridge\Laravel\Http`.

## Convert messages

```php
use Boson\Bridge\Laravel\Http\LaravelHttpAdapter;

$adapter = new LaravelHttpAdapter();

$laravelRequest = $adapter->createRequest($bosonRequest);   // Illuminate\Http\Request
$bosonResponse = $adapter->createResponse($laravelResponse); // Boson response
```

The adapter extends `SymfonyHttpAdapter` from `boson-php/symfony-http-bridge`. The
request is built the same way and then converted to a Laravel request. The response
side is inherited as is: it accepts any Symfony `Response`, which Laravel responses are.

## Handle Boson requests

The conversion happens in a listener of the `SchemeRequestReceived` event of the Boson
runtime (`boson-php/runtime`):

```php
use Boson\WebView\Api\Schemes\Event\SchemeRequestReceived;

$app->on(function (SchemeRequestReceived $e) use ($adapter, $kernel): void {
    $request = $adapter->createRequest($e->request);

    $e->response = $adapter->createResponse($kernel->handle($request));
});
```

## Gotchas

- `createRequest()` returns a `LaravelPatchedRequest`, a subclass of
  `Illuminate\Http\Request` whose `getScheme()` returns the real scheme of the URL
  (for example `laravel`), in lowercase.
- `createResponse()` reads the body with `getContent()`. A response that produces its
  body only while being sent (streamed, binary file) gives an empty body.
- The adapter does not boot Laravel, does not call the kernel and does not serve files
  from `public`. Use `boson-php/laravel-provider` for all of that.
- The constructor accepts a custom `ServerGlobalsProviderInterface` and
  `BodyDecoderInterface` (both optional), see `boson-php/http-bridge`.
