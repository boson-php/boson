---
name: boson-http-static-provider
description: Serves static files from directories as Boson HTTP responses with boson-php/http-static-provider. Use when a Boson application has to answer a request with a file from a public directory (html, css, js, images), when detecting the content type of a file, or when FilesystemStaticProvider, StaticProviderInterface, findFileByRequest, MimeTypeDetectorInterface, ExtensionMimeTypeDetector or ExtInfoMimeTypeDetector from Boson\Component\Http\Static appear.
---

# boson-http-static-provider

`boson-php/http-static-provider` looks up a file by the path of a request
(`Boson\Contracts\Http\RequestInterface`) and returns it as a response with a detected
`content-type`. It does not listen to anything: the caller passes a request and gets a
response or `null`.

## Install

```bash
composer require boson-php/http-static-provider
```

Requires PHP 8.4+. `boson-php/http` is installed as a dependency. `ext-fileinfo` is
optional and is used only by `ExtInfoMimeTypeDetector`.

## Find a file by a request

```php
use Boson\Component\Http\Request;
use Boson\Component\Http\Static\FilesystemStaticProvider;

$static = new FilesystemStaticProvider(__DIR__ . '/public');

$response = $static->findFileByRequest(
    new Request(url: 'https://example.com/css/app.css?v=2'),
);

$response?->body;                           // content of "public/css/app.css"
$response?->headers->first('content-type'); // "text/css; charset=utf-8"
```

The result is `null` when no file matches, so fall back to the application:

```php
$response = $static->findFileByRequest($request) ?? $app->handle($request);
```

Only the path of the URL is used, the scheme, the host and the query are ignored. The
response has the status `200` and the whole file as its body.

## Several directories

The first argument is a directory or a list of them. The first directory that contains
the file wins:

```php
$static = new FilesystemStaticProvider([
    __DIR__ . '/public',
    __DIR__ . '/vendor/acme/assets/public',
]);
```

## Content type detection

The second argument is a `Boson\Component\Http\Static\Mime\MimeTypeDetectorInterface`. The
default one, `ExtensionMimeTypeDetector`, maps the file extension (case-insensitive) to a
mime type. `ExtInfoMimeTypeDetector` reads the file content through `ext-fileinfo`. Each
of them takes another detector to delegate to when it has no answer:

```php
use Boson\Component\Http\Static\Mime\ExtensionMimeTypeDetector;
use Boson\Component\Http\Static\Mime\ExtInfoMimeTypeDetector;

$static = new FilesystemStaticProvider(
    root: __DIR__ . '/public',
    mimeTypeDetector: new ExtensionMimeTypeDetector(
        delegate: new ExtInfoMimeTypeDetector(),
    ),
);
```

A custom detector implements one method:

```php
use Boson\Component\Http\Static\Mime\MimeTypeDetectorInterface;

final readonly class MarkdownMimeTypeDetector implements MimeTypeDetectorInterface
{
    public function findMimeTypeByFile(string $pathname): ?string
    {
        if (\str_ends_with($pathname, '.md')) {
            return 'text/markdown';
        }

        return null;
    }
}
```

## Gotchas

- The path is not normalized and is not checked against the root. A `..` segment is
  passed to the filesystem as is, so `/../secret.txt` reads a file outside the directory.
  Reject such paths before calling the provider when the URL is not trusted.
- The lookup uses the percent-encoded path. A file `a b.html` is looked up as
  `a%20b.html` and is not found.
- Only regular readable files match. A directory gives `null`, there is no `index.html`
  fallback, and a URL without a path (`https://example.com`) gives `null` too.
- A file whose type is not detected is served as `text/html; charset=utf-8`. This includes
  files without an extension.
- `; charset=utf-8` is appended to `text/*`, `application/json`, `application/javascript`
  and `application/xhtml+xml`, unless the detector returns a charset itself.
- The request method is not checked, a `POST` to an existing file returns the file.
- The file is read into memory in full on every call. There are no caching headers, no
  `content-length` and no range support.
- `ExtInfoMimeTypeDetector` without `ext-fileinfo` only delegates, and returns `null` when
  it has no delegate.
- Type-hint `Boson\Component\Http\Static\StaticProviderInterface` in your services.
