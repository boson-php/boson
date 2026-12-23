<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body;

use Boson\Component\Http\Body\Exception\ParsingException;
use Boson\Component\Http\Component\Headers\HeaderReaderInterface;
use Boson\Component\Http\Component\Headers\ParameterizedHeader;
use Boson\Component\Http\Component\Headers\ParameterizedHeader\ParameterizedHeaderReader;
use Boson\Component\Http\Component\Headers\ParameterizedHeader\WhatWgParameterizedHeaderFactory;
use Boson\Contracts\Http\MessageInterface;

/**
 * An "application/x-www-form-urlencoded" body decoder using PHP behaviour.
 *
 * ```
 * // user[name]=John&tags[]=a&tags[]=b
 * $fields = new FormUrlEncodedDecoder()->decode($request);
 *
 * // ['user' => ['name' => 'John'], 'tags' => ['a', 'b']]
 * ```
 *
 * Note: The fields are separated by the "&" only, like the ones of
 *       the `$_POST` superglobal, whatever the "arg_separator.input"
 *       directive of PHP is.
 *
 * Note: The number and the nesting of the fields are limited by
 *       the "max_input_vars" and the "max_input_nesting_level"
 *       directives of PHP.
 *
 * @link https://url.spec.whatwg.org/#application/x-www-form-urlencoded
 *
 * @api
 *
 * @template-implements SpecializedBodyDecoderInterface<array<array-key, mixed>>
 */
final readonly class FormUrlEncodedDecoder implements SpecializedBodyDecoderInterface
{
    /**
     * @var non-empty-lowercase-string
     */
    private const string EXPECTED_CONTENT_TYPE = 'application/x-www-form-urlencoded';

    public function __construct(
        private BodyReader $reader = new BodyReader(),
        /**
         * @var HeaderReaderInterface<ParameterizedHeader>
         */
        private HeaderReaderInterface $contentType = new ParameterizedHeaderReader(
            name: 'content-type',
            factory: new WhatWgParameterizedHeaderFactory(),
        ),
        private FormFieldsComposer $composer = new FormFieldsComposer(),
    ) {}

    public function isDecodable(MessageInterface $message): bool
    {
        $contentType = $this->contentType->read($message->headers);

        return $contentType?->value === self::EXPECTED_CONTENT_TYPE;
    }

    /**
     * @throws ParsingException in case of the number or the nesting
     *         of the fields exceeds the "max_input_vars" or the
     *         "max_input_nesting_level" directive of PHP
     */
    public function decode(MessageInterface $message): array
    {
        return $this->reader->read($message)
            |> self::split(...)
            |> $this->composer->composeFromFields(...);
    }

    /**
     * Returns the (decoded) name and value of each field of the body.
     *
     * @return \Generator<int, array{string, string}>
     */
    private static function split(string $body): \Generator
    {
        $offset = \strspn($body, '&');

        while ($offset < \strlen($body)) {
            $length = \strcspn($body, '&', $offset);
            $pair = \explode('=', \substr($body, $offset, $length), 2);

            yield [\urldecode($pair[0]), \urldecode($pair[1] ?? '')];

            $offset += $length;
            $offset += \strspn($body, '&', $offset);
        }
    }
}
