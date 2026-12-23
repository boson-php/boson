---
name: boson-uri
description: Covers the boson-php/uri package, immutable URI value objects for PHP with Scheme, Authority, UserInfo, Path and Query components. Use when code builds, reads, compares or prints a URI through Boson\Component\Uri classes (Uri, Scheme, Authority, UserInfo, Path, Query), reads query parameters or path segments, or works with the built-in schemes such as Scheme::Https.
---

# boson-uri

`boson-php/uri` provides immutable value objects for a URI (`Uri`) and its components. It only
models and prints URIs: it does not parse strings and does not validate or normalize the values.

## Install

```bash
composer require boson-php/uri
```

Requires PHP 8.4+. Parsing a string into these objects lives in a separate package,
`boson-php/uri-factory` (`new UriFactory()->createUriFromString('https://example.com')`).

## Build a URI from components

```php
use Boson\Component\Uri\Component\Authority;
use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Component\Query;
use Boson\Component\Uri\Component\Scheme;
use Boson\Component\Uri\Component\UserInfo;
use Boson\Component\Uri\Uri;

$uri = new Uri(
    path: new Path(['users', 'a b']),
    query: new Query(['page' => '2', 'tags' => ['a', 'b']]),
    scheme: Scheme::Https,
    authority: new Authority('example.com', 8443, new UserInfo('user', 'secret')),
    fragment: 'top',
);

echo $uri; // "https://user:secret@example.com:8443/users/a%20b?page=2&tags%5B0%5D=a&tags%5B1%5D=b#top"
```

Every argument is optional. The positional order is `(path, query, scheme, authority, fragment)`,
so use named arguments.

## Read components

All data is exposed as properties, not getters, and the values are decoded.

```php
$uri->scheme;    // SchemeInterface|null, has ->name
$uri->authority; // AuthorityInterface|null, has ->host, ->port, ->userInfo
$uri->path;      // PathInterface, never null
$uri->query;     // QueryInterface, never null
$uri->fragment;  // "top", string|null

// Shortcuts into the authority, null when there is no authority
$uri->host;      // "example.com"
$uri->port;      // 8443, null when not set
$uri->user;      // "user"
$uri->password;  // "secret"
```

## Scheme

`Scheme` is an enum-like class. Built-in schemes are constants: `Http`, `Https`, `Data`, `File`,
`Ftp`, `Gopher`, `Ws`, `Wss`.

```php
Scheme::tryFrom('HTTPS') === Scheme::Https; // true, the name is case-insensitive
Scheme::tryFrom('mailto');                  // null, only the built-in schemes are known
Scheme::from('mailto');                     // throws \ValueError
Scheme::cases();                            // list of the built-in schemes

$custom = new Scheme('MailTo');             // a custom scheme
$custom->name;                              // "mailto", the name is lowercased
```

## Path

```php
$path = new Path(['users', 'a b']);

$path->isAbsolute;        // true by default
$path->hasTrailingSlash;  // false by default
\count($path);            // 2
(string) $path;           // "/users/a%20b"

foreach ($path as $segment) { /* "users", "a b" */ }

echo new Path(['a', 'b'], isAbsolute: false);      // "a/b"
echo new Path(['a', 'b'], hasTrailingSlash: true); // "/a/b/"
```

## Query

```php
$query = new Query(['page' => '2', 'tags' => ['a', 'b']]);

$query->has('page');           // true
$query->get('page');           // "2"
$query->get('limit', '10');    // "10", the default for a missing name
$query->getAsInt('page');      // 2, null (or the default) when not an integer
$query->get('tags');           // "a", the first value of a list
$query->getAsArray('tags');    // ['a', 'b']
$query->getAsArray('page');    // ['2'], a single value is wrapped
$query->toArray();             // ['page' => '2', 'tags' => ['a', 'b']]
\count($query);                // 2, the number of names

foreach ($query as $name => $value) { /* "page", "tags[0]", "tags[1]" */ }
```

## Compare and print

```php
$uri->equals($other); // true when all components are equal
(string) $uri;        // same as $uri->toString()
```

Every component has `equals()`, `toString()` and `__toString()` too.

## Gotchas

- The objects are immutable and there are no `with*()` methods. To change a URI create a new `Uri` and pass the components of the old one.
- Pass decoded values (`'a b'`, not `'a%20b'`). Path segments, query names and values and the fragment are percent-encoded on printing, so an encoded value is encoded twice.
- The user info and the host are printed as is, without encoding. The printed URI contains the password.
- A list in a query is printed in the PHP notation: `tags%5B0%5D=a&tags%5B1%5D=b`, not as a repeated `tags=a&tags=b`. A space is printed as `%20`.
- `new Path()` is absolute, so `(string) new Uri()` is `"/"`. For an empty path use `new Path(isAbsolute: false)`.
- An empty path segment is not rejected and breaks the printed path: `new Path(['a', ''])` is printed as `/a/`. `hasTrailingSlash` has no effect on a path without segments.
- `Path::equals()` compares the segments only, `isAbsolute` and `hasTrailingSlash` are ignored.
- An empty query is not printed: there is no trailing `?`. For a missing fragment or password pass `null`, not `''`: an empty string is printed as is (`/#`, `user:@host`).
- `Scheme::Https` and the other constants are not instances of `Scheme` and are typed as `Boson\Contracts\Uri\Component\SchemeInterface`. Type-hint the interfaces from `boson-php/uri-contracts`.
- `new Scheme('https') === Scheme::Https` is false. Use `Scheme::tryFrom()` to get the constant, or compare with `equals()`, which compares the names.
- Nothing is validated: an invalid scheme name or a port out of range is accepted as is.
