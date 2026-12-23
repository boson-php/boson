---
name: boson-http-body-decoder
description: Decodes the body of a Boson HTTP message with boson-php/http-body-decoder, into the parts of a multipart body, the fields of a form, or any other type by a custom decoder. Use when reading submitted form data, application/x-www-form-urlencoded or multipart bodies, uploaded files, nested parts, limiting the size of a body, writing a body decoder for another content type, or when CompoundBodyDecoder, FormUrlEncodedDecoder, MultipartDecoder, BodyPart, FormFieldsComposer, BodyReader or BodyDecoderInterface appear.
---

# boson-http-body-decoder

`boson-php/http-body-decoder` unpacks the body of a message
(`Boson\Contracts\Http\MessageInterface`: a request, a response, or a part of another
message). A decoder takes a message and returns its decoded body, and the decoders are
composed into a tree: the decoder of a multipart body has a decoder for its parts.

## Install

```bash
composer require boson-php/http-body-decoder
```

Requires PHP 8.5. `boson-php/http` is installed as a dependency.

## Decode a body

`CompoundBodyDecoder` picks the decoder by the `Content-Type` header of the message:

```php
use Boson\Component\Http\Body\CompoundBodyDecoder;
use Boson\Component\Http\Body\FormUrlEncodedDecoder;
use Boson\Component\Http\Body\MultipartDecoder;

$decoder = new CompoundBodyDecoder([
    new FormUrlEncodedDecoder(),
    new MultipartDecoder(),
]);

$body = $decoder->decode($request);
```

| Decoder | Content type | Decoded body |
|---|---|---|
| `FormUrlEncodedDecoder` | `application/x-www-form-urlencoded` | an array of the fields, like `$_POST` |
| `MultipartDecoder` | `multipart/*` | a list of `BodyPart` |
| none of the given ones | any other | the body as is |

## Read the parts of a multipart body

A part is a message too: `$part->headers` and `$part->body` are properties.

```php
// --AAAA
// content-disposition: inline
// content-type: application/json
//
// {"example": "asd"}
// --AAAA--

[$part] = new MultipartDecoder()->decode($request);

$part->headers->first('content-type'); // "application/json"
$part->body;                           // '{"example": "asd"}'
```

Every part is returned, whether it is a field of a form, an uploaded file or anything else.

## Decode the parts too

The first argument of `MultipartDecoder` is the decoder of the parts. Without it the body
of a part is a string:

```php
$decoder = new MultipartDecoder(new CompoundBodyDecoder([
    new JsonDecoder(),           // your own decoder, see below
    new FormUrlEncodedDecoder(),
    new MultipartDecoder(),      // the parts of a part
]));

[$part] = $decoder->decode($request);

$part->body; // ['example' => 'asd']
```

The nesting is decoded as deep as the decoders are composed, not deeper.

## Get the fields of a form

The fields of a `multipart/form-data` body are composed from its parts:

```php
use Boson\Component\Http\Body\FormFieldsComposer;

$fields = new FormFieldsComposer()->composeFromParts(
    parts: new MultipartDecoder()->decode($request),
);

// ['user' => ['name' => 'John'], 'tags' => ['a', 'b']]
```

The result has the same shape as the one of `FormUrlEncodedDecoder`. An uploaded file is
a part with a `filename` parameter, it is not a field:

```php
use Boson\Component\Http\Component\Headers\ParameterizedHeader\ParameterizedHeaderReader;
use Boson\Component\Http\Component\Headers\ParameterizedHeader\WhatWgParameterizedHeaderFactory;

$reader = new ParameterizedHeaderReader('content-disposition', new WhatWgParameterizedHeaderFactory());

foreach (new MultipartDecoder()->decode($request) as $part) {
    $disposition = $reader->read($part->headers); // null without the header

    if (isset($disposition?->parameters['filename'])) {
        \file_put_contents($target, $part->body);
    }
}
```

## Write a decoder for another type

Implement `SpecializedBodyDecoderInterface`. `BodyReader::read()` returns the whole body
as a string, even when the body is a sequence of chunks:

```php
use Boson\Component\Http\Body\BodyReader;
use Boson\Component\Http\Body\SpecializedBodyDecoderInterface;
use Boson\Contracts\Http\MessageInterface;

final readonly class JsonDecoder implements SpecializedBodyDecoderInterface
{
    public function __construct(
        private BodyReader $reader = new BodyReader(),
    ) {}

    public function isDecodable(MessageInterface $message): bool
    {
        return \str_starts_with((string) $message->headers->first('content-type'), 'application/json');
    }

    public function decode(MessageInterface $message): mixed
    {
        return \json_decode($this->reader->read($message), true, flags: \JSON_THROW_ON_ERROR);
    }
}
```

## Handle errors and limit the size

Every error extends `Boson\Component\Http\Body\Exception\BodyDecoderException`: a malformed
or unclosed multipart body, a missing boundary, too many fields, a body over the size limit.

A body larger than 8 MiB is rejected by default. Pass a `BodyReader` to change the limit:

```php
$reader = new BodyReader(maxSize: 64 * 1024);

$decoder = new CompoundBodyDecoder([
    new FormUrlEncodedDecoder($reader),
    new MultipartDecoder(reader: $reader),
]);
```

## Gotchas

- `decode()` takes a message and returns its decoded body, whose type depends on the
  decoder: check it (`\is_array()`, `instanceof BodyPart`) after `CompoundBodyDecoder`.
- A body of an unsupported content type is returned as is, a string or a sequence of
  chunks. It is not an error and not an empty array.
- `MultipartDecoder` does not filter the parts and does not build the fields. Use
  `FormFieldsComposer::composeFromParts()` for the `$_POST` shape.
- Field names follow the PHP rules: `a[b]` and `a[]` become nested arrays, a dot or a
  space in a name becomes `_`, a repeated name keeps the last value, a numeric name
  becomes an `int` key.
- More fields than `max_input_vars` of `php.ini`, or a field nested deeper than
  `max_input_nesting_level`, throw. So do more than 1020 parts of a multipart body
  (the `maxParts` argument of `MultipartDecoder`) and more than 100 headers of a part.
- A body that is a generator is consumed by reading. The second read throws.
- Headers of the parts are read the way a browser writes them: a backslash is a plain
  character, and `%22` is a quote. For a client that escapes a quote as `\"`, pass
  `new ParameterizedHeaderReader('content-disposition')` to `FormFieldsComposer` and
  `new ParameterizedHeaderReader('content-type')` as the `contentType` argument of
  `MultipartDecoder`: the reader follows the RFC 9110 by default. These classes belong
  to the `boson-php/http` package (`Boson\Component\Http\Component\Headers`).
- The value and the parameter names of a `ParameterizedHeader` are in lowercase:
  compare `$header->value` with `'form-data'`, read `$header->parameters['filename']`.
- `FormUrlEncodedDecoder::decode()` does not check the content type, it parses any body
  it is given. Check `isDecodable()` first or use `CompoundBodyDecoder`.
