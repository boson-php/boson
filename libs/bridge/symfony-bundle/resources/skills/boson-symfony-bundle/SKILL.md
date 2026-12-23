---
name: boson-symfony-bundle
description: Runs a Symfony application as a Boson desktop application with boson-php/symfony-bundle. Use when adding a native window to a Symfony project, registering BosonBundle, setting BosonRuntime as the Symfony Runtime class, writing config/packages/boson.yaml (window, schemes, entrypoint, static directories), injecting Boson\Application into Symfony services, or when the Boson\Bridge\Symfony namespace appears.
---

# boson-symfony-bundle

`boson-php/symfony-bundle` runs a Symfony application inside a Boson window. There is no
HTTP server: the Symfony Runtime component starts Boson instead of handling one request,
the webview opens the entrypoint URL, and every request of a registered scheme is
converted to a Symfony request and handled by the kernel in the same process.

## Install

```bash
composer require boson-php/symfony-bundle
```

Requires PHP 8.4+ and Symfony 6.4, 7 or 8 (`symfony/http-kernel`, `symfony/runtime`,
`symfony/dependency-injection`, `symfony/config`).

Register the bundle in `config/bundles.php`:

```php
return [
    // ...
    Boson\Bridge\Symfony\BosonBundle::class => ['all' => true],
];
```

Set the runtime class in `composer.json` of the application (or in the `APP_RUNTIME`
environment variable):

```json
{
    "extra": {
        "runtime": {
            "class": "Boson\\Bridge\\Symfony\\Runtime\\BosonRuntime"
        }
    }
}
```

After that an entry script that returns the kernel (like `public/index.php`) starts the
Boson application instead of handling a single request. A script that returns anything
else, like `bin/console`, runs as usual.

## Configure

`config/packages/boson.yaml`, all keys are optional, the values below are the defaults
unless noted:

```yaml
boson:
    name: boson                  # application name and window title
    schemes: [boson]             # schemes handled by Symfony
    is_debug: '%kernel.debug%'
    is_quit_on_close: true
    window:
        entrypoint: 'boson://localhost' # the URL opened on start
        width: 640               # WindowCreateInfo::DEFAULT_WIDTH
        height: 480              # WindowCreateInfo::DEFAULT_HEIGHT
        is_visible: true
        is_resizable: true
        is_always_on_top: false
        is_click_through: false
        decorations: default     # default, dark_mode, frameless, transparent
        flags: []                # platform-dependent webview flags
        enable_context_menu: ~   # null: depends on the debug mode
        enable_dev_tools: ~      # null: depends on the debug mode
        storage: false           # false or a directory for the webview session data
    static:
        directory: ['%kernel.project_dir%/public']
```

Print the reference with `php bin/console config:dump-reference boson`.

## How requests are handled

The runner boots the kernel, takes `Boson\Application` from the container and listens
to the `SchemeRequestReceived` event:

- A file found in the `static.directory` list is returned as the response.
- Otherwise `SymfonyHttpAdapter` (`boson-php/symfony-http-bridge`) creates a Symfony
  request, `Kernel::handle()` processes it, the response is converted back, and
  `terminate()` is called.

Routes, controllers and Twig are the usual Symfony ones.

## Use Boson in services

`Boson\Application` is a public autowirable service:

```php
use Boson\Application;
use Symfony\Component\HttpFoundation\Response;

final readonly class CloseController
{
    public function __construct(
        private Application $app,
    ) {}

    public function __invoke(): Response
    {
        $this->app->window->close();

        return new Response();
    }
}
```

The Symfony event dispatcher is passed to the application as its event dispatcher.
`SymfonyHttpAdapter` is a public service too.

## Gotchas

- `schemes` must contain the scheme of `window.entrypoint`. Changing one without the
  other leaves the window without responses.
- The `static` section has no default of its own: declare `static` (even with the
  default `directory`) to get files from `public` served.
- The kernel is booted once and handles all requests of the running application, so
  services keep their state between requests.
- The entrypoint is also available as the `boson.entrypoint` container parameter.
- Streamed and binary file responses come out with an empty body (see
  `boson-php/symfony-http-bridge`).
- Replace parts by defining your own services with the ids `StaticProviderInterface`,
  `BodyDecoderInterface` and `ServerGlobalsProviderInterface`: they are used instead of
  the defaults. A custom `StaticProviderInterface` service must be declared
  `public: true`, the runner takes it from the container directly and fails on a private
  one. Additional body decoders and server globals providers are added with the
  `boson.http.body_decoder` and `boson.globals.server` tags.
- With `boson-php/compiler` installed the bundle adds the `boson:init`, `boson:compile`
  and `boson:pack` console commands.
