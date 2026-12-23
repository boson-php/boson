---
name: boson-laravel-provider
description: Runs a Laravel application as a Boson desktop application with boson-php/laravel-provider, on top of Laravel Octane. Use when adding a native window to a Laravel project, publishing or editing the "boson" entry script, changing the window or scheme of a Laravel desktop app, accessing Boson\Application from Laravel code, or when Boson\Bridge\Laravel\Provider\LaravelServiceProvider or Worker appear.
---

# boson-laravel-provider

`boson-php/laravel-provider` runs Laravel inside a Boson window. There is no HTTP
server: the webview opens a custom scheme (`laravel://app`), every request of that
scheme is converted to a Laravel request and handled by an Octane worker in the same
process.

## Install

```bash
composer require boson-php/laravel-provider
```

Requires PHP 8.4+, `laravel/framework` and `laravel/octane` 2.9+. The request conversion
comes from `boson-php/laravel-http-bridge`, which requires `illuminate/http` 12.

`LaravelServiceProvider` is discovered by Laravel automatically. Publish its files:

```bash
php artisan vendor:publish --provider="Boson\Bridge\Laravel\Provider\LaravelServiceProvider"
```

This copies two files:

- `boson` into the project root: the entry script of the desktop application.
- `config/octane.php`: the Octane listeners used by the worker.

Start the application with the published script:

```bash
php boson
```

## The entry script

`boson` is a plain PHP file meant to be edited. It creates everything in order:

```php
$bridge = new LaravelHttpAdapter();

$static = new FilesystemStaticProvider([__DIR__ . '/public']);

$boson = new Application(new ApplicationCreateInfo(
    schemes: ['laravel'],
    debug: false,
    window: new WindowCreateInfo(
        width: 1400,
        height: 800,
    ),
));

$worker = new Worker(new ApplicationFactory($basePath), $boson);
$worker->boot();

$boson->on(function (SchemeRequestReceived $e) use ($bridge, $static, $worker): void {
    if ($e->response = $static->findFileByRequest($e->request)) {
        $e->stopPropagation();

        return;
    }

    $request = $bridge->createRequest($e->request);

    $worker->handle($request, new RequestContext());

    $e->response = $bridge->createResponse($worker->getResponse());
});

$boson->webview->url = 'laravel://app';
```

Change the window, the debug mode and other options in `ApplicationCreateInfo` and
`WindowCreateInfo`. A file found in `public` is returned as is, everything else goes to
Laravel.

## Access Boson from Laravel

During a request `Boson\Application` is bound in the container, so it can be injected:

```php
use Boson\Application;

Route::get('/close', function (Application $boson) {
    $boson->window->close();
});
```

## Gotchas

- The scheme in `schemes` and the scheme of `$boson->webview->url` must match. A request
  of a scheme that is not listed is not passed to Laravel.
- The Laravel application is created once by `Worker::boot()` and cloned for each
  request, as in any Octane worker. Code must be safe for a long-lived process.
- An exception that escapes the Laravel kernel is reported through the Octane
  `WorkerErrorOccurred` event and is not rethrown. `Worker::getResponse()` is not reset
  in that case: it still returns the response of the previous successful request, or
  `null` when there was none.
- `Worker::handleTask()` does nothing, Octane tasks are not supported.
- The provider merges its `octane.php` into the `octane` config, and publishes the same
  file as `config/octane.php`. Check an existing Octane config before publishing.
- The response body is read as a string, streamed and file download responses come out
  empty (see `boson-php/laravel-http-bridge`).
