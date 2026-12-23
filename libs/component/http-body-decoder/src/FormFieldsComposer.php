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
 * Composes the fields of a form the way PHP composes
 * the `$_POST` superglobal.
 *
 * ```
 * $fields = new FormFieldsComposer()->composeFromFields([
 *     ['user[name]', 'John'],
 *     ['tags[]', 'a'],
 *     ['tags[]', 'b'],
 * ]);
 *
 * // ['user' => ['name' => 'John'], 'tags' => ['a', 'b']]
 * ```
 *
 * The fields of a "multipart/form-data" body are composed from its parts:
 *
 * ```
 * $fields = new FormFieldsComposer()->composeFromParts(
 *     parts: new MultipartDecoder()->decode($request),
 * );
 * ```
 *
 * Note: A field without a name is not a part of the result.
 *
 * Note: The number and the nesting of the fields are limited by
 *       the "max_input_vars" and the "max_input_nesting_level"
 *       directives of PHP.
 *
 * @api
 */
final readonly class FormFieldsComposer
{
    public function __construct(
        /**
         * @var HeaderReaderInterface<ParameterizedHeader>
         */
        private HeaderReaderInterface $contentDisposition = new ParameterizedHeaderReader(
            name: 'content-disposition',
            factory: new WhatWgParameterizedHeaderFactory(),
        ),
    ) {}

    /**
     * Composes the fields from the parts of a form: Each part that is
     * a field, unlike an uploaded file (a part with the "filename").
     *
     * @link https://www.rfc-editor.org/rfc/rfc7578.html#section-4.2
     *
     * @api
     *
     * @param iterable<mixed, MessageInterface> $parts
     *
     * @return array<array-key, mixed>
     * @throws ParsingException in case of the number or the nesting
     *         of the fields exceeds the "max_input_vars" or the
     *         "max_input_nesting_level" directive of PHP
     */
    public function composeFromParts(iterable $parts): array
    {
        return $this->getFields($parts)
            |> $this->composeFromFields(...);
    }

    /**
     * @param iterable<mixed, MessageInterface> $parts
     *
     * @return \Generator<int, array{string, mixed}>
     */
    private function getFields(iterable $parts): \Generator
    {
        foreach ($parts as $part) {
            $disposition = $this->contentDisposition->read($part->headers);

            if ($disposition?->value !== 'form-data') {
                continue;
            }

            if (isset($disposition->parameters['filename']) || isset($disposition->parameters['filename*'])) {
                continue;
            }

            yield [$disposition->parameters['name'] ?? '', $part->body];
        }
    }

    /**
     * @api
     *
     * @param iterable<mixed, array{string, mixed}> $fields the name and
     *        the value of each field, in the order of the fields
     *
     * @return array<array-key, mixed>
     * @throws ParsingException in case of the number or the nesting
     *         of the fields exceeds the "max_input_vars" or the
     *         "max_input_nesting_level" directive of PHP
     */
    public function composeFromFields(iterable $fields): array
    {
        $limit = (int) \ini_get('max_input_vars');
        $depth = (int) \ini_get('max_input_nesting_level');

        $names = [];
        $values = [];

        foreach ($fields as [$name, $value]) {
            if ($name === '') {
                continue;
            }

            // Otherwise the fields above the limit are lost silently, while
            // the rest of an unlimited sequence is not read at all
            if (\count($values) >= $limit) {
                throw ParsingException::becauseTooManyFields($limit);
            }

            // Otherwise the field is lost along with the fields
            // of the same name, with a warning or without it
            if (\substr_count($name, '[') > $depth) {
                throw ParsingException::becauseTooDeepField($depth);
            }

            // A value is not always a string, so it does not pass through the parser
            $names[] = self::encode($name) . '=' . \count($values);
            $values[] = $value;
        }

        \parse_str(\implode(self::getSeparator(), $names), $result);

        \array_walk_recursive($result, static function (mixed &$index) use ($values): void {
            // @phpstan-ignore offsetAccess.invalidOffset (each leaf is the index of its value, which is written above)
            $index = $values[$index];
        });

        return $result;
    }

    /**
     * Returns the name in the encoded form, which
     * cannot contain a separator of the names.
     *
     * @param non-empty-string $name
     *
     * @return non-empty-string
     */
    private static function encode(string $name): string
    {
        return '%' . \rtrim(\chunk_split(\bin2hex($name), 2, '%'), '%');
    }

    /**
     * Returns the separator of the names, which is NOT always the "&".
     *
     * @return non-empty-string
     */
    private static function getSeparator(): string
    {
        $separators = (string) \ini_get('arg_separator.input');

        if ($separators === '') {
            return '&';
        }

        return $separators[0];
    }
}
