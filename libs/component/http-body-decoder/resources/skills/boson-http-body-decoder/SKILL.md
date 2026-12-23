---
name: boson-http-body-decoder
description: Decodes the body of a Boson HTTP request into an array of fields with boson-php/http-body-decoder. Use when reading submitted form data, application/x-www-form-urlencoded or multipart/form-data bodies, writing a body decoder for another content type, or when BodyDecoderFactory, FormUrlEncodedDecoder, MultipartFormDataDecoder, BodyDecoderInterface or SpecializedBodyDecoderInterface from Boson\Component\Http\Body appear.
---

# boson-http-body-decoder

`boson-php/http-body-decoder` turns the body of a request
(`Boson\Contracts\Http\RequestInterface`) into an array of fields, like `$_POST`. A
decoder takes a request and returns an array.

## Install

```bash
composer require boson-php/http-body-decoder
```

Requires PHP 8.4+. `boson-php/http` is installed as a dependency.

## Decode a body

`BodyDecoderFactory` picks the first decoder that supports the request:

```php
use Boson\Component\Http\Body\BodyDecoderFactory;
use Boson\Component\Http\Body\FormUrlEncodedDecoder;
use Boson\Component\Http\Body\MultipartFormDataDecoder;

$decoder = new BodyDecoderFactory([
    new FormUrlEncodedDecoder(),
    new MultipartFormDataDecoder(),
]);

$fields = $decoder->decode($request);
```

| Decoder | Content type | Result |
|---|---|---|
| `FormUrlEncodedDecoder` | `application/x-www-form-urlencoded` | fields by the PHP rules, `a[b]=1` is nested |
| `MultipartFormDataDecoder` | `multipart/form-data` with a boundary | a flat map of a field name to the content of its part |
| none of the given ones | any other | `[]` |

```php
// content-type: application/x-www-form-urlencoded
// user[name]=John&tags[]=a&tags[]=b
$decoder->decode($request); // ['user' => ['name' => 'John'], 'tags' => ['a', 'b']]

// content-type: multipart/form-data; boundary=AAAA
// a part "title" with the content "Hello"
$decoder->decode($request); // ['title' => 'Hello']
```

## Write a decoder for another type

Implement `SpecializedBodyDecoderInterface` and add it to the factory:

```php
use Boson\Component\Http\Body\SpecializedBodyDecoderInterface;
use Boson\Contracts\Http\RequestInterface;

final readonly class JsonDecoder implements SpecializedBodyDecoderInterface
{
    public function isDecodable(RequestInterface $request): bool
    {
        return $request->headers->first('content-type') === 'application/json';
    }

    public function decode(RequestInterface $request): array
    {
        return (array) \json_decode($request->body, true, flags: \JSON_THROW_ON_ERROR);
    }
}
```

Type-hint `BodyDecoderInterface` in the code that only needs to decode a request.

## Gotchas

- `BodyDecoderFactory::decode()` never throws. An unsupported content type and a decoder
  that fails both give `[]`, so an empty array does not mean an empty form.
- `FormUrlEncodedDecoder` supports the request only when the `content-type` is exactly
  `application/x-www-form-urlencoded`. With a parameter, such as `; charset=UTF-8`, the
  request is not decoded by the factory.
- `FormUrlEncodedDecoder::decode()` called directly does not check the content type, it
  parses any body. Check `isDecodable()` first or use `BodyDecoderFactory`.
- Url-encoded field names follow the PHP rules: `a[b]` and `a[]` become nested arrays, a
  dot or a space in a name becomes `_`, a repeated name keeps the last value.
- `MultipartFormDataDecoder` does not build nested arrays. The name `tags[]` is the key
  `'tags[]'`, and a repeated name keeps the last value.
- An uploaded file is returned like a field: the key is the field name and the value is
  the file content as a string. The file name and the headers of the part are not
  available.
- Only the parts with a `Content-Disposition: form-data; name="..."` header are returned,
  and the name must be in double quotes.
- The lines of a multipart body must be separated by `\r\n`. A body with bare `\n` gives
  `[]`.
- The decoders take a request only, there is no decoding of a response.
