---
name: boson-globals-provider
description: Builds the PHP $_SERVER array for a Boson HTTP request with boson-php/globals-provider. Use when code needs server globals for a request handled inside a Boson application, when writing a framework bridge, or when ProcessServerGlobalsProvider, RequestServerGlobalsProvider, CompoundServerGlobalsProvider or ServerGlobalsProviderInterface appear.
---

# boson-globals-provider

`boson-php/globals-provider` turns a Boson request (`Boson\Contracts\Http\RequestInterface`)
into the array a PHP application expects in `$_SERVER`. There is no web server in a Boson
application, so the values have to be built for every request.

## Install

```bash
composer require boson-php/globals-provider
```

Requires PHP 8.5. The request object comes from `boson-php/http` or any other
implementation of `boson-php/http-contracts`.

## Build the server globals

Each provider returns one part of the array, `CompoundServerGlobalsProvider` merges them:

```php
use Boson\Component\GlobalsProvider\CompoundServerGlobalsProvider;
use Boson\Component\GlobalsProvider\ProcessServerGlobalsProvider;
use Boson\Component\GlobalsProvider\RequestServerGlobalsProvider;

$provider = new CompoundServerGlobalsProvider([
    new ProcessServerGlobalsProvider(),
    new RequestServerGlobalsProvider(),
]);

$server = $provider->getServerGlobals($request);

echo $server['REQUEST_URI']; // "/path?query=value"
```

| Provider | Provides |
|---|---|
| `ProcessServerGlobalsProvider` | The `$_SERVER` of the running process, plus `DOCUMENT_ROOT` and `SERVER_SOFTWARE`, the same for any request |
| `RequestServerGlobalsProvider` | Method, target, scheme, host, port, headers and time of the given request |
| `EmptyServerGlobalsProvider` | Nothing |
| `CompoundServerGlobalsProvider` | The values of the given providers, a later one overrides an earlier one |

The order matters: put `ProcessServerGlobalsProvider` first, otherwise the values of the
process replace the ones of the request.

## Replace the source values

`ProcessServerGlobalsProvider` reads `$_SERVER` once, in the constructor. Pass an array to
use other values:

```php
$provider = new ProcessServerGlobalsProvider(['SCRIPT_FILENAME' => '/app/index.php']);

echo $provider->getServerGlobals($request)['DOCUMENT_ROOT']; // "/app"
```

`RequestServerGlobalsProvider` accepts a PSR-20 clock for `REQUEST_TIME` and
`REQUEST_TIME_FLOAT`, the system time is used without it:

```php
$provider = new RequestServerGlobalsProvider($clock);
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

- Keys that depend on the URL are optional. `REQUEST_SCHEME` needs a scheme, `HTTPS` is
  set to `"on"` only for `https` and `wss`, `SERVER_NAME`, `SERVER_PORT` and `HTTP_HOST`
  need a host. Read them with `??`, do not assume they exist.
- `HTTP_HOST` contains the port only when the URL has an explicit one. `SERVER_PORT`
  falls back to the default port of the scheme (80 or 443).
- `PATH_INFO` is the decoded path and is missing when a segment is `.` or `..`, or
  contains an encoded slash, a backslash or a null byte. `REQUEST_URI` is always present
  and stays encoded.
- `QUERY_STRING` is the normalized query, so it may differ byte by byte from the
  original URL.
- `REMOTE_ADDR` is always `127.0.0.1`, `SERVER_PROTOCOL` is always `HTTP/1.1`. There is
  no `REMOTE_PORT`.
- Headers become `HTTP_*` keys. `Content-Type` and `Content-Length` are also provided
  without the prefix. The `Proxy` header and any header with an underscore in its name
  are dropped.
- Repeated header values are joined with `", "` (`"; "` for `Cookie`). Conflicting values
  of `Host`, `Content-Type` or `Content-Length` drop the header.
- `ProcessServerGlobalsProvider` keeps only scalar values with non-empty string keys, so
  `argv` is not in the result.
