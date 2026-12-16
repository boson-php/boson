---
name: boson-uri
description: Covers the boson-php/uri package, immutable URI and URL value objects for PHP with Scheme, Authority, UserInfo, Path and Query components. Use when code builds, reads, modifies, compares or prints a URI or URL through Boson\Component\Uri classes (Uri, Url, Scheme, Authority, UserInfo, Path, Query), reads query parameters or path segments, or uses withScheme, withPath, withQuery and similar methods.
---

# boson-uri

`boson-php/uri` provides immutable value objects for a URI reference (`Uri`), a URL (`Url`) and their
components. It only models and prints URIs: it does not parse strings, resolve references or normalize.

## Install

```bash
composer require boson-php/uri
```

Requires PHP `^8.5`, no extensions. Parsing a string into these objects lives in a separate package,
`boson-php/uri-factory` (`new Rfc3986UriFactory()->createUriFromString('https://example.com')`).

## Build a URI from components

```php
use Boson\Component\Uri\Component\{Authority, Path, Query, Scheme, UserInfo};
use Boson\Component\Uri\{Uri, Url};

$url = new Url(
    scheme: Scheme::Https,
    authority: new Authority('example.com', 8443, new UserInfo('user', 'p@ss')),
    path: new Path(['users', 'a b'], isAbsolute: true),
    query: new Query(['page' => '2', 'tags' => ['a', 'b'], 'debug' => null]),
    fragment: 'top',
);

echo $url; // "https://user:p%40ss@example.com:8443/users/a%20b?page=2&tags=a&tags=b&debug#top"
```

- `Url` always has a scheme. `Uri` is a URI reference, so every argument is optional and the scheme may be `null`.
- Everything except the path is optional and defaults to `null` (the path defaults to an empty `Path`).

```php
echo new Uri(path: new Path(['users'], true));                                 // "/users"
echo new Uri(fragment: 'top');                                                 // "#top"
echo new Url(Scheme::of('mailto'), path: new Path(['user@example.com']));      // "mailto:user@example.com"
echo new Url(Scheme::File, new Authority(), new Path(['etc', 'hosts'], true)); // "file:///etc/hosts"
```

## Read components

All data is exposed as properties, not getters, and all values are decoded.

```php
$url->scheme;    // SchemeInterface (nullable on Uri)
$url->authority; // AuthorityInterface|null, has ->host, ->port, ->userInfo
$url->path;      // PathInterface, never null
$url->query;     // QueryInterface|null
$url->fragment;  // "top", string|null

// Shortcuts into the authority, null when there is no authority
$url->host;      // "example.com"
$url->port;      // 8443, null when not written explicitly
$url->username;  // "user"
$url->password;  // "p@ss"
```

## Change a URI

Objects are immutable: every `with*()` returns a copy.

```php
$copy = $url
    ->withScheme(Scheme::Http)
    ->withAuthority($url->authority->withPort(null)->withUserInfo(null))
    ->withPath(new Path([''], true))
    ->withQuery(null)
    ->withFragment(null);

echo $copy; // "http://example.com/"
```

`Authority` has `withHost()`, `withPort()` and `withUserInfo()`. `Path`, `Query` and `UserInfo` have no
modifiers, create a new instance instead.

## Scheme

`Scheme` is an enum-like class. Built-in schemes are constants: `Http`, `Https`, `Data`, `File`, `Ftp`,
`Gopher`, `Ws`, `Wss`.

```php
Scheme::of('HTTPS') === Scheme::Https; // true, of() returns the built-in one when it exists
echo Scheme::of('MailTo');             // "mailto", a custom scheme, the name is lowercased
Scheme::tryFrom('mailto');             // null, from() and tryFrom() know built-in schemes only
Scheme::from('mailto');                // throws \ValueError
Scheme::isBuiltin('https');            // true
Scheme::Https->port;                   // 443, default port, network schemes only (not Data, File or custom)
$scheme->name;                         // "https"
```

Use `Scheme::of()` for an arbitrary name. `new Scheme('https')` throws `InvalidSchemeException`
because the name is built-in.

## Path

```php
$path = new Path(['users', 'a b'], true);

$path->isAbsolute; // true
$path->isEmpty;    // false
$path->at(1);      // "a b", null when the index is missing
$path[0];          // "users"
$path->contains('users'); // true
\count($path);     // 2
$path->absolute;   // "/users/a%20b"
$path->relative;   // "users/a%20b"

foreach ($path as $index => $segment) { /* decoded segments */ }
```

An empty segment is the empty part between two slashes: `new Path([''], true)` is `/`,
`new Path(['users', ''], true)` is `/users/`, `new Path()` is the empty path.

## Query

```php
$query = new Query(['page' => '2', 'tags' => ['a', 'b'], 'debug' => null]);

$query->get('page');             // "2"
$query->get('limit', '10');      // "10"
$query->getAsInt('page');        // 2, null (or the default) when not an integer
$query->getAsBool('debug');      // null, FILTER_VALIDATE_BOOL rules ("yes", "off", "1")
$query->get('tags');             // "b", the last value of a repeated name
$query->getAsArray('tags');      // ['a', 'b']
$query->has('debug');            // true
$query->toArray();               // ['page' => '2', 'tags' => ['a', 'b'], 'debug' => null]
$query['tags'];                  // ['a', 'b'], same values as toArray()
```

## Compare and print

```php
$url->equals($other);       // true when all components are equal, a string is never equal
(string) $url;              // same as $url->toString(), json_encode() gives this string too

echo new Query(['q' => 'a b']);                                         // "q=a+b"
echo new Query(['q' => 'a b'])->withPrinter(new Rfc3986QueryPrinter()); // "q=a%20b"
```

`Rfc3986QueryPrinter` is in `Boson\Component\Uri\Component\Query`. Each component and the URI itself
accept a printer through `withPrinter()`.

## Gotchas

- Pass decoded values everywhere (`'a b'`, not `'a%20b'`). Encoding happens only when printing, so an
  already encoded value is encoded twice. Only string output (`toString()`, `absolute`, `relative`) is encoded.
- `null` and empty differ: `withQuery(new Query())` prints a trailing `?`, `withFragment('')` prints `#`,
  `null` removes the component. A missing password is `null`, `new UserInfo('user', '')` throws.
- With an authority the path must be empty or absolute, without one it cannot start with `//`. Otherwise
  the constructor, `withAuthority()` and `withPath()` throw `IncompatibleUriComponentsException`.
- An absolute path needs at least one segment: the root is `new Path([''], true)`, not `new Path([], true)`.
  A segment may contain `/`, it is printed as `%2F`, so do not `explode()` a printed path to get segments.
- Query values are strings, `null` or lists of them. `new Query(['page' => 2])` and nested arrays throw
  `InvalidQueryException`.
- `getAsArray()` returns `[]` for a name that occurs once, it does not wrap a single value.
- `get('debug', 'x')` returns `null` when the parameter exists without a value, the default applies only
  to a missing name.
- `\count($query)` counts distinct names, while `foreach` yields every pair in order, repeating the name.
- `$uri->port` is the explicit port only. For the scheme default read `port` from a network scheme constant.
- Compare with `equals()`, not `===` or `==`. The host is compared as is (case-sensitive), query order
  matters, printers are ignored. Custom schemes and unserialized schemes are not guaranteed identical.
- Array writes (`$path[0] = 'x'`, `unset($query['a'])`) throw `\BadMethodCallException`.
- `(string) $userInfo`, the printed URI and JSON contain the password. Only `var_dump()` output redacts it.
- All package exceptions extend `Boson\Component\Uri\Exception\InvalidUriComponentException`
  (an `\InvalidArgumentException`).
