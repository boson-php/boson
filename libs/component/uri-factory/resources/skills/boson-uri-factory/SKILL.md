---
name: boson-uri-factory
description: Parses strings into Boson URI objects with boson-php/uri-factory. Use when creating a Uri from a string, parsing a path, a query string or a scheme into the boson-php/uri components, replacing the parser of one component, or when UriFactory, createUriFromString, UriPathFactory, UriQueryFactory or UriSchemeFactory from Boson\Component\Uri\Factory appear.
---

# boson-uri-factory

`boson-php/uri-factory` creates the `Uri` objects of `boson-php/uri` from strings. The
parsing follows the PHP rules: `parse_url()` for the URI and `parse_str()` for the query.

## Install

```bash
composer require boson-php/uri-factory
```

Requires PHP 8.4+. `boson-php/uri` is installed as a dependency, the `boson-uri` skill
covers the objects the factory returns.

## Parse a string

```php
use Boson\Component\Uri\Factory\UriFactory;

$factory = new UriFactory();

$uri = $factory->createUriFromString('https://user:pass@example.com:8080/path/to%20x?foo=bar#frag');

$uri->scheme?->name;     // "https"
$uri->host;              // "example.com"
$uri->port;              // 8080
$uri->user;              // "user"
$uri->password;          // "pass"
(string) $uri->path;     // "/path/to%20x", the segments are "path" and "to x"
$uri->query->get('foo'); // "bar"
$uri->fragment;          // "frag"
```

A relative reference is accepted too:

```php
echo $factory->createUriFromString('/path?key=value#top'); // "/path?key=value#top"
```

The argument is a `string` or a `\Stringable`. A `Boson\Contracts\Uri\UriInterface` object
is not parsed again, its copy is returned.

## Parse a single component

Each component has its own factory in `Boson\Component\Uri\Factory\Component`:

```php
use Boson\Component\Uri\Factory\Component\UriPathFactory;
use Boson\Component\Uri\Factory\Component\UriQueryFactory;
use Boson\Component\Uri\Factory\Component\UriSchemeFactory;

echo new UriPathFactory()->createPathFromString('/api/v1/');           // "/api/v1/"
echo new UriQueryFactory()->createQueryFromString('q=a+b&tags[]=php'); // "q=a%20b&tags%5B0%5D=php"
echo new UriSchemeFactory()->createSchemeFromString('HTTPS');          // "https"
```

`createSchemeFromString()` returns the built-in constant (`Scheme::Https`) for a known
scheme and a new `Scheme` for any other name.

## Replace a component parser

`UriFactory` takes the component factories as the `schemes`, `paths` and `queries`
arguments. Each one is an interface from `boson-php/uri-factory-contracts`
(`Boson\Contracts\Uri\Factory\Component`):

```php
$factory = new UriFactory(queries: new MyQueryFactory());
```

## Handle errors

`createUriFromString()` throws `Boson\Component\Uri\Factory\Exception\InvalidUriException`
(an `\InvalidArgumentException`) when a `\Stringable` cannot be cast to a string or when
a component factory rejects its part. A string that cannot be parsed is not an error, see
the first gotcha.

## Gotchas

- A string that PHP cannot parse does not throw. `http://example.com:99999/path` and
  `http:///x` give an empty `Uri` (no scheme, no authority, an empty path). Check the
  components you need, do not rely on an exception.
- A string without a scheme is a path, not a host: `example.com/x` gives a `Uri` with no
  authority and the path `example.com/x`.
- Nothing is normalized except the scheme, which is lowercased. The case of the host, the
  default port and the dot segments stay as written.
- Repeated and trailing slashes of a path collapse: `//a///b/` becomes `/a/b/`.
- The returned components are decoded. `/c%2Fd` has one segment `c/d`.
- A `+` is read as a space both in the query and in the path, so `/a+b` is printed back
  as `/a%20b`.
- The query follows the PHP rules: `tags[]=a&tags[]=b` is a list read with
  `->query->getAsArray('tags')`, a repeated name without brackets keeps the last value,
  a dot or a space in a name becomes `_`.
- The printed URI may differ byte by byte from the input: `q=a+b` is printed as
  `q=a%20b`, `tags[]=a` as `tags%5B0%5D=a`.
- An empty password (`https://user:@example.com`) becomes `null`, an empty user info
  (`https://@example.com`) is dropped, an empty fragment (`/a#`) becomes `null`.
- `UriSchemeFactory::createSchemeFromString('')` throws. The other component factories
  accept an empty string.
- Type-hint `Boson\Contracts\Uri\Factory\UriFactoryInterface` in your services.
