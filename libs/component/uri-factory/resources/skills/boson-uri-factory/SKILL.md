---
name: boson-uri-factory
description: Parses strings into Boson URI and URL objects with boson-php/uri-factory. Use when creating a Uri or Url from a string, resolving a relative reference against a base URL, choosing between RFC 3986 and WHATWG (browser-like) parsing, handling invalid URLs, or when Rfc3986UriFactory, WhatWgUrlFactory, createUriFromString or createUrlFromString appear.
---

# boson-uri-factory

`boson-php/uri-factory` creates the `Uri` and `Url` objects of `boson-php/uri` from
strings. It has two parsers: a strict RFC 3986 one and a WHATWG one that behaves like a
browser.

## Install

```bash
composer require boson-php/uri-factory
```

Requires PHP 8.5. `boson-php/uri` is installed as a dependency, the `boson-uri` skill
covers the objects the factories return.

## Pick a factory

| | `Rfc3986UriFactory` | `WhatWgUrlFactory` |
|---|---|---|
| Creates | `Uri` and `Url` | `Url` only |
| Input | Kept as written | Normalized like a browser does |
| Invalid characters (a space, `[` in a query) | Rejected | Percent-encoded |
| `+` in a query | A literal plus | A space |
| Non-ASCII host | Rejected | Converted to Punycode |

Use `WhatWgUrlFactory` for URLs that come from a browser, a webview or a user. Use
`Rfc3986UriFactory` when the string must be kept as is or may be a relative reference.

## Parse a string

```php
use Boson\Component\Uri\Factory\Rfc3986UriFactory;
use Boson\Component\Uri\Factory\WhatWgUrlFactory;

$rfc = new Rfc3986UriFactory();

echo $rfc->createUriFromString('/path?key=value#top');            // "/path?key=value#top"
echo $rfc->createUrlFromString('HTTPS://Example.com:443/a/../b'); // "https://Example.com:443/a/../b"

$whatwg = new WhatWgUrlFactory();

echo $whatwg->createUrlFromString('HTTPS://Example.com:443/a/../b'); // "https://example.com/b"
echo $whatwg->createUrlFromString('https://example.com/a b');        // "https://example.com/a%20b"
```

`createUriFromString()` accepts any URI reference, including a relative one, and returns
a `Uri`. `createUrlFromString()` returns a `Url`, which always has a scheme.

## Resolve a relative reference

The second argument of `createUrlFromString()` is the base URL:

```php
echo $rfc->createUrlFromString('../c', 'https://example.com/a/b'); // "https://example.com/c"

$rfc->createUrlFromString('/path'); // throws InvalidUriException, a base URL is required
```

The base is used only when the first argument is relative. An absolute URL ignores the
base, even an invalid one.

## Handle invalid input

Both factories throw `Boson\Component\Uri\Factory\Exception\InvalidUriException` (an
`\InvalidArgumentException`):

```php
use Boson\Component\Uri\Factory\Exception\InvalidUriException;

try {
    $url = $whatwg->createUrlFromString($input);
} catch (InvalidUriException $e) {
    // The message does not contain the input, since it may hold credentials
}
```

## Query parsing

The query parser is the `queries` argument of a factory. To read `+` as a space with the
RFC 3986 factory:

```php
use Boson\Component\Uri\Factory\Component\Query\FormUrlEncodedQueryFactory;

$factory = new Rfc3986UriFactory(queries: new FormUrlEncodedQueryFactory());

$factory->createUriFromString('?q=a+b')->query->get('q'); // "a b"
```

## Gotchas

- Type-hint the contracts in your services: `Boson\Contracts\Uri\Factory\UriFactoryInterface`
  and `UrlFactoryInterface`. `WhatWgUrlFactory` implements only the second one and has
  no `createUriFromString()`.
- `Rfc3986UriFactory` does not normalize anything: the case of the host, the default
  port and the dot segments stay as written, so two spellings of one URL are not
  `equals()`.
- `Rfc3986UriFactory` rejects a string a browser accepts, like `https://example.com/a b`
  or `?tags[]=x`. Such characters must already be percent-encoded.
- A string without a scheme is a relative path, not a host: `createUriFromString('example.com')`
  gives a `Uri` whose path is `example.com`, and `createUrlFromString('example.com')` throws.
- There is no array notation in a query. In `tags%5B%5D=x&tags%5B%5D=y` the name is
  `tags[]`: read it with `->query->getAsArray('tags[]')`.
- A missing query is `null` and an empty one (`https://example.com?`) is an empty
  object, so use `$url->query?->get('key')`.
- The returned components are decoded: `/a%2Fb/c` has the first path segment `a/b`.
- An empty password (`https://user:@example.com`) becomes `null`, an empty user info
  (`https://@example.com`) is dropped.
- The factories only read strings. To change a parsed URL use the `with*()` methods of
  the returned object.
