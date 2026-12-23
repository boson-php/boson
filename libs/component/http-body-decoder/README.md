<a href="https://github.com/boson-php/boson">
    <img align="center" src="https://habrastorage.org/webt/-8/h1/5o/-8h15o6klbga13kzsltqqmk8jlm.png" />
</a>

---

<p align="center">
    <a href="https://packagist.org/packages/boson-php/http-body-decoder"><img src="https://poser.pugx.org/boson-php/http-body-decoder/require/php?style=for-the-badge" alt="PHP 8.5+"></a>
    <a href="https://packagist.org/packages/boson-php/http-body-decoder"><img src="https://poser.pugx.org/boson-php/http-body-decoder/version?style=for-the-badge" alt="Latest Stable Version"></a>
    <a href="https://packagist.org/packages/boson-php/http-body-decoder"><img src="https://poser.pugx.org/boson-php/http-body-decoder/v/unstable?style=for-the-badge" alt="Latest Unstable Version"></a>
    <a href="https://raw.githubusercontent.com/boson-php/boson/blob/master/LICENSE"><img src="https://poser.pugx.org/boson-php/http-body-decoder/license?style=for-the-badge" alt="License MIT"></a>
    <a href="https://t.me/boson_php"><img src="https://img.shields.io/static/v1?label=&message=Join+To+Community&color=24A1DE&style=for-the-badge&logo=telegram&logoColor=white" alt="Telegram" /></a>
</p>
<p align="center">
    <a href="https://github.com/boson-php/http-body-decoder/actions/workflows/tests.yml"><img src="https://img.shields.io/github/actions/workflow/status/boson-php/boson/tests.yml?label=Tests&style=flat-square&logo=unpkg"></a>
</p>

## Installation

Boson package is available as Composer repository and can 
be installed using the following command in a root of your project:

```bash
composer require boson-php/http-body-decoder
```

## Usage

A decoder takes a message (a request, a response or a part of another
message) and returns its decoded body:

```php
use Boson\Component\Http\Body\CompoundBodyDecoder;
use Boson\Component\Http\Body\FormUrlEncodedDecoder;
use Boson\Component\Http\Body\MultipartDecoder;

$decoder = new CompoundBodyDecoder([
    new FormUrlEncodedDecoder(),
    new MultipartDecoder(),
]);

// user[name]=John&tags[]=a&tags[]=b
$fields = $decoder->decode($request);

// ['user' => ['name' => 'John'], 'tags' => ['a', 'b']]
```

The decoder is selected by the `Content-Type` header of the message. A body
of another type is returned as is, while a malformed body of a supported type
throws a `Boson\Component\Http\Body\Exception\BodyDecoderException`.

A "multipart" body is decoded into its parts. A part is a message with its
own headers and body, whether it is a field of a form, an uploaded file
or anything else:

```php
foreach (new MultipartDecoder()->decode($request) as $part) {
    echo $part->headers->first('content-type'); // "application/json"
    echo $part->body;                           // '{"example": "value"}'
}
```

The decoders are composed into a tree: The body of each part is decoded
by the decoder passed to the `MultipartDecoder`.

```php
$decoder = new MultipartDecoder(new CompoundBodyDecoder([
    new JsonDecoder(), // A decoder of your own, the package does not provide it
    new MultipartDecoder(),
]));

[$part] = $decoder->decode($request);

echo $part->body['example']; // "value"
```

The fields of a form are composed from the parts of its body:

```php
use Boson\Component\Http\Body\FormFieldsComposer;

$fields = new FormFieldsComposer()->composeFromParts(
    parts: new MultipartDecoder()->decode($request),
);
```

## Documentation

- You can learn more [about what a Boson is](https://bosonphp.com/doc/0.19/introduction).
- Information [about the configs](https://bosonphp.com/doc/0.19/configuration) is 
  available on the [corresponding pages](https://bosonphp.com/doc/0.19/application-configuration).
- A more detailed description of working with the [application](https://bosonphp.com/doc/0.19/application), 
  [windows](https://bosonphp.com/doc/0.19/window) and [webview](https://bosonphp.com/doc/0.19/webview) 
  is also available.
- Also, do not miss the detailed guide on additional apps for working with 
  [function bindings](https://bosonphp.com/doc/0.19/bindings-api),
  [scripts](https://bosonphp.com/doc/0.19/scripts-api),
  [request interception](https://bosonphp.com/doc/0.19/schemes-api), and more.
- If you want to build an application based on 
  [Symfony](https://bosonphp.com/doc/0.19/symfony-adapter), 
  [Laravel](https://bosonphp.com/doc/0.19/laravel-adapter) and 
  [others](https://bosonphp.com/doc/0.19/psr7-adapter), 
  then similar functionality is also available.

## Community

- Any questions left? You can ask them 
  [in the chat `t.me/boson_php`](https://t.me/boson_php)!

## Contributing

Boson is an Open Source, [community-driven project](https://github.com/boson-php/boson/graphs/contributors). 
Join them [contributing code](https://bosonphp.com/doc/0.19/contribution).
