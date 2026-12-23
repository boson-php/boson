---
name: boson-http
description: Covers the boson-php/http package, the HTTP value objects of the Boson PHP framework (Request, Response, JsonResponse, HeadersMap, Method, StatusCode). Use when creating or reading an HTTP request or response in Boson code, building html or json responses, working with headers, HTTP methods or status codes, or when code imports Boson\Component\Http.
---

# boson-http

`boson-php/http` provides HTTP messages: an immutable `Request`, a mutable `Response` (and `JsonResponse`), their headers and the enum-like `Method` and `StatusCode` value objects. It only describes messages, it does not send or receive them, and it is not PSR-7.

## Install

```bash
composer require boson-php/http
```

Requires PHP 8.4+.

## Responses

```php
use Boson\Component\Http\Component\StatusCode;
use Boson\Component\Http\JsonResponse;
use Boson\Component\Http\Response;

new Response('<h1>Hello</h1>');                                  // 200, text/html; charset=utf-8
new Response('Not Found', 404);
new Response('raw', StatusCode::Created, ['Content-Type' => 'text/plain']);
new JsonResponse(['error' => 'Not Found'], StatusCode::NotFound); // application/json
```

Argument order is `(body, status, headers)`. The status is an `int` or a status code object. The `content-type` header is added only when you do not pass your own.

A response is mutable, its properties are assigned directly:

```php
$response = new Response();

$response->body = 'New content';
$response->status = 201;                           // becomes StatusCode::Created
$response->headers->set('Cache-Control', 'no-cache'); // replaces all values of the header
$response->headers->add('Set-Cookie', 'a=1');         // appends one more value
$response->headers->remove('X-Debug');
$response->headers = ['X-Only' => 'value'];           // replaces the whole set
```

`JsonResponse` throws `\JsonException` on data that cannot be encoded. Its fourth argument `jsonEncodingFlags` replaces the default flags (`JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT`).

## Requests

```php
use Boson\Component\Http\Request;

$request = new Request(
    method: 'POST',
    url: 'https://example.com/api/users?page=2',
    headers: ['Content-Type' => 'application/json'],
    body: '{"name":"Boson"}',
);

echo $request->method;                    // POST
echo $request->url;                       // https://example.com/api/users?page=2
$request->url->query->get('page');        // "2"
$request->headers->first('content-type'); // "application/json"
$request->body;                           // '{"name":"Boson"}'
```

Argument order is `(method, url, headers, body)`, all optional (`GET`, `about:blank`, no headers, empty body). `$request->url` is a `Boson\Contracts\Uri\UriInterface`, its parts and parsing rules belong to the `boson-php/uri` and `boson-php/uri-factory` packages.

A request is immutable. The `with*()` methods return a copy, so the result must be assigned:

```php
$request = $request
    ->withMethod('PUT')
    ->withUrl('https://example.com/api')
    ->withHeaders([...$request->headers->toArray(), 'X-Debug' => '1'])
    ->withBody('New content');
```

`Request::createFromRequest()` and `Response::createFromResponse()` copy a message of any other implementation of `boson-php/http-contracts`.

## Headers

Names are case-insensitive and are stored in lowercase, a header keeps a list of values:

```php
$headers = $request->headers;

$headers->first('Content-Type');             // "application/json", or null
$headers->first('x-missing', 'default');     // "default"
$headers->all('accept');                     // ['text/html', 'application/json'], or []
$headers->has('content-type');               // true
$headers->contains('accept', 'text/html');   // true when one of the values is exactly this
$headers->toArray();                         // ['accept' => ['text/html', 'application/json'], ...]
\count($headers);                            // number of names

foreach ($headers as $name => $value) {
    // the lowercase name is repeated once per value
}
```

When passing headers, a value is a string, a `\Stringable` object or a list of them:

```php
new Response(headers: ['Set-Cookie' => ['a=1', 'b=2']]);
```

## Methods and status codes

`Method` and `StatusCode` (namespace `Boson\Component\Http\Component`) look like enums but are classes with constants, so non-standard values are possible. Use `create()` when the value may be anything:

```php
use Boson\Component\Http\Component\Method;
use Boson\Component\Http\Component\StatusCode;
use Boson\Component\Http\Component\StatusCode\StatusCodeCategory;

Method::create('post') === Method::Post;          // true, the name is case-insensitive
Method::create('propfind')->name;                 // "PROPFIND", a non-standard method
Method::tryFrom('propfind');                      // null, from() throws \ValueError
Method::Put->isIdempotent;                        // true
Method::Put->isSafe;                              // false, both are null for a non-standard method

StatusCode::create(404) === StatusCode::NotFound; // true
StatusCode::NotFound->code;                       // 404
StatusCode::NotFound->reason;                     // "Not Found"
(string) StatusCode::NotFound;                    // "404 Not Found"
(string) StatusCode::create(298, 'Custom');       // "298 Custom", a non-standard status code
StatusCode::NotFound->category === StatusCodeCategory::ClientError; // true
```

`from()`, `tryFrom()` and `cases()` know only the predefined values. The categories are `Informational`, `Successful`, `Redirection`, `ClientError` and `ServerError`.

## Gotchas

- This is not PSR-7: there are no `getHeader()`, `getStatusCode()` or `getBody()`. Data is read from the properties `method`, `url`, `status`, `headers`, `body`.
- `Request` has only `with*()` methods, `Response` has none of them and is changed in place. There are no named constructors like `Response::json()`, use `new JsonResponse()`.
- `$request->method` and `$response->status` are objects, not a string and an int. Compare with `=== Method::Post`, `->equals(Method::Post)` or read `->name` / `->code`.
- `Method::Get` and `StatusCode::Ok` are class constants, not enum cases: they are not instances of `Method` / `StatusCode` and have no `->value`. Type-hint `MethodInterface` and `StatusCodeInterface` from `boson-php/http-contracts`.
- A constructor does not look up the predefined values: `new Method('GET')->isSafe` is `null`, `new StatusCode(404)->reason` is `''` and its `category` is `null`. Use the constant or `create()`.
- `$status->toString()` returns only the reason phrase, the string cast returns the code and the reason.
- The request URL is not validated. A relative one (`/api/users`) is kept as is, and a string that cannot be parsed becomes an empty URL without an exception.
- A header value must be a string or a `\Stringable`: an `int` such as `['Content-Length' => 42]` is a `\TypeError`, pass `'42'`. Leading and trailing spaces of a value are trimmed.
- Header values are never split or joined: `Accept: text/html, application/json` is one value, and `contains()` compares the whole value. `first()` returns only the first value.
- Header names must be valid tokens and values must not contain line breaks. Such errors extend `Boson\Component\Http\Exception\InvalidComponentArgumentException` (an `\InvalidArgumentException`). An empty name throws even on reading.
- The default `content-type` is added only by the `Response` constructor, not by a later assignment of `headers`. A `Request` gets no default headers at all.
- The `Response` constructor removes `content-length` when `transfer-encoding` is passed. A `Request` keeps both headers.
- The body is always a string. The package does not parse bodies, see `boson-php/http-body-decoder` for forms.
