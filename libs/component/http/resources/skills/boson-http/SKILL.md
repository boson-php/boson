---
name: boson-http
description: Covers the boson-php/http package, the immutable HTTP value objects of the Boson PHP framework (Request, Response, HeadersMap, Method, StatusCode). Use when creating or reading an HTTP request or response in Boson code, building html, json, text, redirect or streamed responses, working with headers, HTTP methods or status codes, or when code imports Boson\Component\Http.
---

# boson-http

`boson-php/http` provides immutable HTTP messages: `Request`, `Response`, their headers (`HeadersMap`) and the enum-like `Method` and `StatusCode` value objects. It only describes messages, it does not send or receive them, and it is not PSR-7.

## Install

```bash
composer require boson-php/http
```

Requires PHP 8.5+ and `ext-pcre`.

## Responses

Prefer the named constructors, they set the `content-type` unless you pass your own:

```php
use Boson\Component\Http\Component\StatusCode;
use Boson\Component\Http\Response;

Response::html('<h1>Hello</h1>');                       // text/html; charset=utf-8
Response::text('Hello');                                // text/plain; charset=utf-8
Response::json(['error' => 'Not Found'], StatusCode::NotFound); // application/json
Response::redirect('/login');                           // 302 + "location" header
Response::redirect('/moved', StatusCode::MovedPermanently);

new Response('raw body', 201, ['X-Custom' => 'value']); // no content-type is added
```

Argument order is `(body, status, headers)`. The status is an `int` or a status code object.

`Response::json()` throws `\JsonException` on data that cannot be encoded. Its `flags` argument replaces the defaults, so keep them when adding your own:

```php
Response::json($data, flags: Response::DEFAULT_JSON_ENCODING_FLAGS | \JSON_PRETTY_PRINT);
```

A body produced on demand is a sequence of string chunks:

```php
$response = Response::stream(function () {
    yield 'Hello';
    yield 'World';
});

foreach ($response->body as $chunk) { /* ... */ }
```

## Requests

```php
use Boson\Component\Http\Request;

$request = new Request(
    method: 'POST',
    url: 'https://example.com/api/users',
    headers: ['Content-Type' => 'application/json'],
    body: '{"name":"Boson"}',
);

echo $request->method;                    // POST
echo $request->url;                       // https://example.com/api/users
$request->headers->first('content-type'); // "application/json"
$request->body;                           // '{"name":"Boson"}'
```

Argument order is `(method, url, headers, body)`, all optional (`GET`, `about:blank`, no headers, empty body). `$request->url` is a URL object (`Boson\Contracts\Uri\UrlInterface`), its parts and parsing rules belong to the `boson-php/uri` and `boson-php/uri-factory` packages.

## Changing a message

Everything is `readonly`. The `with*()` methods return a copy, so the result must be assigned:

```php
$response = $response
    ->withStatus(201)
    ->withHeader('Cache-Control', 'no-cache')  // replaces all values of the header
    ->withAddedHeader('Set-Cookie', 'a=1')     // appends one more value
    ->withoutHeader('X-Debug')
    ->withBody('New content');

$request = $request->withMethod('PUT')->withUrl('https://example.com/api');
```

`withHeaders([...])` replaces the whole set of headers.

## Headers

`$message->headers` is a `Boson\Component\Http\Component\HeadersMap`. Names are case-insensitive and are stored in lowercase, a header keeps a list of values:

```php
$headers = $response->headers;

$headers->first('Content-Type');         // "text/html; charset=utf-8", or null
$headers->first('x-missing', 'default'); // "default"
$headers->all('set-cookie');             // ['a=1', 'b=2'], or []
$headers->has('content-type');           // true
$headers->toArray();                     // ['set-cookie' => ['a=1', 'b=2'], ...]
\count($headers);                        // number of values, not of names

foreach ($headers as $name => $value) {
    // the lowercase name is repeated once per value
}
```

When passing headers, a value is a string, an int, a `\Stringable` object or a list of them:

```php
new Response(headers: ['Content-Length' => 42, 'Set-Cookie' => ['a=1', 'b=2']]);
```

A `\Stringable` object is kept as is and is returned back as the same object, so a value read by `first()`, `all()` or the iteration is `string|\Stringable`, while `toArray()` always provides strings. Cast a value before passing it to a string function:

```php
$type = (string) $headers->first('content-type');

\str_starts_with($type, 'text/html');
```

Do not check the class of a header value. To get a decoded header, use a reader (`Boson\Component\Http\Component\Headers\HeaderReaderInterface`): it takes the headers and returns its own type, whatever is stored. For a value followed by parameters (`Content-Type`, `Content-Disposition`):

```php
use Boson\Component\Http\Component\Headers\ParameterizedHeader\ParameterizedHeaderReader;

// content-type: text/html; charset=utf-8
$type = new ParameterizedHeaderReader('content-type')->read($headers);

$type?->value;                 // "text/html", lowercase; $type is null without the header
$type?->parameters['charset']; // "utf-8", the parameter names are lowercase
```

Quoted parameters follow the RFC 9110 (`\"` is a quote). Pass `new WhatWgParameterizedHeaderFactory()` as the second argument to read them the way a browser writes multipart forms (`%22` is a quote).

## Methods, status codes and protocols

`Method`, `StatusCode` and `Protocol` (namespace `Boson\Component\Http\Component`) look like enums but are classes with constants, so non-standard values are possible. Use `of()` when the value may be anything:

```php
use Boson\Component\Http\Component\Method;
use Boson\Component\Http\Component\StatusCode;

Method::of('post') === Method::Post;         // true, the name is case-insensitive
Method::of('propfind')->name;                // "PROPFIND", a non-standard method
Method::tryFrom('propfind');                 // null, from() throws \ValueError
Method::Put->isIdempotent;                   // true
Method::Put->isSafe;                         // false, both are null for a non-standard method

StatusCode::of(404) === StatusCode::NotFound; // true
StatusCode::NotFound->code;                   // 404
StatusCode::NotFound->reason;                 // "Not Found"
(string) StatusCode::NotFound;                // "404 Not Found"
StatusCode::of(298)->reason;                  // null, a non-standard status code
new StatusCode(298, 'Custom');                // non-standard code with a reason phrase
```

```php
use Boson\Component\Http\Component\Protocol;

Protocol::of('http/1.1') === Protocol::Http11; // true, the name is case-insensitive
Protocol::of('HTTP/2.0') === Protocol::Http20; // true, the minor version "0" is implied
Protocol::Http2 === Protocol::Http20;          // true, Http2 and Http3 are aliases
Protocol::Http20->name;                        // "HTTP"
Protocol::Http20->version;                     // "2"
Protocol::Http20->toString();                  // "HTTP/2"
Protocol::of('IRC/6.9')->version;              // "6.9", a non-standard protocol
Protocol::of('websocket')->version;            // null, the version is optional
```

`from()`, `tryFrom()`, `cases()` and `isBuiltin()` know only the predefined values. `of()` returns the predefined value or creates a new object and remembers it. Its second argument creates that object instead, and is called only when there is neither a predefined value nor a remembered one:

```php
$status = StatusCode::of(298, static fn(StatusCode $base) => new StatusCode(
    code: $base->code,
    reason: 'Custom',
    category: $base->category,
));

StatusCode::of(298) === $status; // true, while $status is referenced somewhere
```

`of()` returns the same object for the same value, so the values obtained from `of()` and the constants may be compared with `===`. An object created by `new` is always a separate one, even with the same code or name: use `equals()` when the object may be created by a constructor or come from another implementation.

```php
use Boson\Component\Http\Component\StatusCode\StatusCodeCategory;

$category = $response->status->category;

$category === StatusCodeCategory::Successful; // 2xx
$category === StatusCodeCategory::Internal;   // 6xx-9xx, a non-HTTP status for internal use
$category->name;                              // "Successful", "Client Error", ...
$category->isError;                           // true for 4xx and 5xx, null for the internal ones
```

`StatusCodeCategory` is enum-like too: the predefined categories are constants typed as `StatusCodeCategoryInterface`, a custom one is `new StatusCodeCategory('Custom', isError: true)`. `StatusCodeCategory::tryFromHttpStatusCode()` returns `null` for a code that is not a three-digit integer, `fromHttpStatusCode()` throws `\ValueError` for it.

## Gotchas

- This is not PSR-7: there are no `getHeader()`, `getStatusCode()`, `getBody()` or streams. Data is read from the properties `method`, `url`, `status`, `headers`, `body`, and from `name`, `isSafe`, `isIdempotent`, `code`, `reason` on the value objects. There are no getters.
- `$request->method` and `$response->status` are objects, not a string and an int. Compare with `=== Method::Post`, `->equals(Method::Post)` or read `->name` / `->code`. `$request->method === 'GET'` and `$response->status === 200` are always false.
- `Method::Get` and `StatusCode::Ok` are class constants, not enum cases: `Method::Get instanceof Method` is false, there is no `->value`, and they are typed as `MethodInterface` / `StatusCodeInterface` from `boson-php/http-contracts`. Type-hint those interfaces.
- A constructor creates exactly what it is given and does not look up the predefined values: `new Method('GET')->isSafe` and `new StatusCode(404)->reason` are `null`, and `new StatusCode(404)->category` is `null` too. Use the constant or `of()` to get a predefined value, and pass everything explicitly to create a custom one, like `new StatusCode(404, 'Failure', StatusCodeCategory::ClientError)`.
- A request URL must be absolute: `new Request(url: '/api/users')` throws an exception implementing `Boson\Contracts\Uri\Factory\Exception\InvalidUriExceptionInterface`. A redirect target may be relative, it is just a header value.
- `Response::redirect()` accepts only 3xx statuses and a non-empty URL.
- Header values are never split or joined: `Accept: text/html, application/json` is one value. `first()` returns only the first of several values. There is no `contains()`: whether a header "contains" a value depends on the syntax of that header.
- Header names differing only in case are one header, and their values are merged when passed together. An empty list of values removes the header.
- Headers must be a map: a non-empty list like `['text/html']` is rejected. Names must be valid tokens and values must not contain line breaks. Reading by an invalid name does not throw: `has()` returns `false`, `all()` returns `[]`, `first()` returns the default.
- `toArray()` keys are lowercase, and a numeric header name becomes an `int` key.
- A body is a `string`, a list of string chunks or a `\Traversable` of them. An array with keys (like decoded data) is rejected, use `Response::json()` for data. The package does not parse bodies, JSON decoding of `$request->body` is up to the caller.
- A `\Generator` passed as a body is read only once and is shared between the copies made by `with*()`. Pass a closure to `Response::stream()` when the body may be read several times.
- A chunked body is not buffered: check `\is_string($message->body)` before treating it as a string.
- All validation errors of this package extend `\InvalidArgumentException` (`Boson\Component\Http\Exception\*`).
