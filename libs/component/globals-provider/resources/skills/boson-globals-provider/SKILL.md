---
name: boson-globals-provider
description: Builds the PHP $_SERVER array for a Boson HTTP request with boson-php/globals-provider. Use when code needs server globals for a request handled inside a Boson application, when writing a framework bridge, or when StaticServerGlobalsProvider, DefaultServerGlobalsProvider, CompoundServerGlobalsProvider, EmptyServerGlobalsProvider or ServerGlobalsProviderInterface from Boson\Component\GlobalsProvider appear.
---

# boson-globals-provider

`boson-php/globals-provider` turns a Boson request (`Boson\Contracts\Http\RequestInterface`)
into the array a PHP application expects in `$_SERVER`. There is no web server in a Boson
application, so the values have to be built for every request.

## Install

```bash
composer require boson-php/globals-provider
```

Requires PHP 8.4+. The request object comes from `boson-php/http` or any other
implementation of `boson-php/http-contracts`.

## Build the server globals

Each provider returns one part of the array, `CompoundServerGlobalsProvider` merges them:

```php
use Boson\Component\GlobalsProvider\CompoundServerGlobalsProvider;
use Boson\Component\GlobalsProvider\DefaultServerGlobalsProvider;
use Boson\Component\GlobalsProvider\StaticServerGlobalsProvider;

$provider = new CompoundServerGlobalsProvider([
    new StaticServerGlobalsProvider(),
    new DefaultServerGlobalsProvider(),
]);

$server = $provider->getServerGlobals($request);

echo $server['REQUEST_URI']; // "/path?query=value"
```

| Provider | Provides |
|---|---|
| `StaticServerGlobalsProvider` | The `$_SERVER` of the running process, plus `DOCUMENT_ROOT`, `SERVER_NAME`, `SERVER_PORT` and `SERVER_SOFTWARE` when they are missing, the same for any request |
| `DefaultServerGlobalsProvider` | `REQUEST_METHOD`, `REQUEST_URI`, `PATH_INFO`, `QUERY_STRING`, `HTTP_HOST`, `REMOTE_ADDR`, `REMOTE_PORT`, `REQUEST_TIME`, `REQUEST_TIME_FLOAT` and the `HTTP_*` headers of the given request |
| `EmptyServerGlobalsProvider` | Nothing |
| `CompoundServerGlobalsProvider` | The values of the given providers, a later one overrides an earlier one |

The order matters: put `StaticServerGlobalsProvider` first, otherwise the values of the
process replace the ones of the request.

## Replace the source values

`StaticServerGlobalsProvider` reads `$_SERVER` once, in the constructor. Pass an array to
use other values:

```php
$provider = new StaticServerGlobalsProvider(['SCRIPT_FILENAME' => '/app/index.php']);

echo $provider->getServerGlobals($request)['DOCUMENT_ROOT']; // "/app"
```

`DefaultServerGlobalsProvider` accepts a PSR-20 clock for `REQUEST_TIME` and
`REQUEST_TIME_FLOAT`, the system time is used without it:

```php
$provider = new DefaultServerGlobalsProvider($clock);
```

## Add your own values

Implement `ServerGlobalsProviderInterface` and append it to the compound provider:

```php
use Boson\Component\GlobalsProvider\ServerGlobalsProviderInterface;
use Boson\Contracts\Http\RequestInterface;

final readonly class AppEnvServerGlobalsProvider implements ServerGlobalsProviderInterface
{
    public function getServerGlobals(RequestInterface $request): array
    {
        return ['APP_ENV' => 'prod'];
    }
}
```

The result is `array<non-empty-string, scalar>`: no nested arrays, no `null`.

## Gotchas

- There are no `SERVER_PROTOCOL`, `REQUEST_SCHEME` and `HTTPS` keys. Add them with your own
  provider when the application needs them.
- `REMOTE_ADDR` and `REMOTE_PORT` are the host and the port of the request URL, not of a
  client. Without a host they are `127.0.0.1` and `80`. The port `80` is used for any
  scheme, `https` too, when the URL has no explicit port.
- `HTTP_HOST` is built as `host:port` and always contains the port. A `Host` header of the
  request replaces it with the header value.
- `SERVER_NAME` and `SERVER_PORT` do not describe the request. They come from the process
  or are the placeholders `0.0.0.0` and `0`.
- `DOCUMENT_ROOT` is the directory of `SCRIPT_FILENAME`, or the current working directory
  without it.
- `PATH_INFO`, `REQUEST_URI` and `QUERY_STRING` are printed from the parsed URL and stay
  percent-encoded, so they may differ byte by byte from the original (`q=a+b` becomes
  `q=a%20b`). An empty path becomes `/`.
- Every header becomes an `HTTP_*` key, `Content-Type` is `HTTP_CONTENT_TYPE`. There are no
  `CONTENT_TYPE` and `CONTENT_LENGTH` keys without the prefix.
- A header with several values keeps only the last one, the values are not joined.
- `StaticServerGlobalsProvider` keeps only scalar values with non-empty string keys, so
  `argv` is not in the result.
- `REMOTE_PORT` is an `int`, `REQUEST_TIME` is an `int` and `REQUEST_TIME_FLOAT` is a
  `float`, the other values of the request are strings.
