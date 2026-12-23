---
name: boson-spiral-bridge
description: Runs a Spiral Framework application as a Boson desktop application with boson-php/spiral-bridge. Use when adding a native window to a Spiral project, registering BosonBootloader, writing the "boson" config file, running the boson:start console command, serving static files or Spiral HTTP routes inside a Boson webview, or when the Boson\Bridge\Spiral namespace appears.
---

# boson-spiral-bridge

`boson-php/spiral-bridge` runs a Spiral application inside a Boson window. There is no
HTTP server: the webview opens the start URL, every request of a registered scheme is
converted to a PSR-7 request and handled by the Spiral HTTP layer in the same process.

## Install

```bash
composer require boson-php/spiral-bridge
```

Requires PHP 8.4+ and Spiral Framework 3.15+ (`spiral/framework`, `spiral/http`,
`spiral/boot`, `spiral/core`). The namespace is `Boson\Bridge\Spiral`.

## Register the bootloader

Add `Boson\Bridge\Spiral\Bootloader\BosonBootloader` to the bootloaders of the
application kernel:

```php
use Boson\Bridge\Spiral\Bootloader\BosonBootloader;

protected function defineBootloaders(): array
{
    return [
        // ...
        BosonBootloader::class,
    ];
}
```

It loads three more bootloaders: `CommandBootloader` (the console command),
`StaticBootloader` (static files) and `HttpBootloader` (Spiral HTTP).

## Configure

Create the `boson.php` config file in the config directory of the application:

```php
use Boson\ApplicationCreateInfo;
use Boson\Window\WindowCreateInfo;

return [
    // Directories to serve static files from
    'static' => [
        directory('public'),
    ],

    // The URL opened in the window on start
    'init-url' => 'http://localhost/',

    // The Boson application configuration
    'application' => new ApplicationCreateInfo(
        schemes: ['http'],
        debug: false,
        window: new WindowCreateInfo(
            title: 'My Application',
        ),
    ),
];
```

The defaults are: no static directories, `http://localhost/` as `init-url` and a default
`ApplicationCreateInfo`. The config is available in code as
`Boson\Bridge\Spiral\Config\BosonConfig` with `getStaticFiles()`, `getInitUrl()` and
`getApplicationCreateInfo()`.

## Run

Run the `boson:start` console command through the console entry script of the
application:

```bash
php app.php boson:start
```

The command opens the `boson` container scope, creates `Boson\Application` in it and
calls `run()`. It blocks until the application is closed.

## How requests are handled

Two listeners of the `SchemeRequestReceived` event are attached to the application:

- A file found in the `static` directories is returned as the response.
- Otherwise the request is converted by `Psr7HttpAdapter` (`boson-php/psr-http-bridge`),
  passed to `Spiral\Http\Http::handle()` inside the Spiral `http` scope, and the PSR-7
  response is converted back.

Routes, middleware and controllers are the usual Spiral ones.

## Gotchas

- `schemes` in `ApplicationCreateInfo` must contain the scheme of `init-url`. The
  default `ApplicationCreateInfo` has no schemes, so without the `application` key no
  request reaches Spiral.
- `Boson\Application` is bound only in the `boson` scope (`BosonScope::Boson`). It is
  created by `boson:start` and cannot be resolved from the root scope.
- A PSR-17 `ServerRequestFactoryInterface` must be available in the container, the HTTP
  bootloader takes it from there.
- An exception thrown while handling a request is reported to the Spiral
  `ExceptionHandlerInterface` and the request is left without a response.
- The application is long-lived: the container is not rebuilt between requests, only
  the Spiral finalizer runs after each of them.
- The PSR-7 request has no raw body stream and no uploaded files, form data is in
  `getParsedBody()` (see `boson-php/psr-http-bridge`).
- `static` accepts a list of directories or a single directory string.
