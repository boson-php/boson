<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Headers\ParameterizedHeader;

/**
 * Creates the header according to the RFC 9110, where a character
 * of a quoted value may be escaped with a backslash.
 *
 * ```
 * $header = new Rfc9110ParameterizedHeaderFactory()
 *     ->createHeaderFromString('form-data; name="a\"b"; filename="C:\\dir\\file.txt"');
 *
 * echo $header->parameters['name'];     // 'a"b'
 * echo $header->parameters['filename']; // 'C:\dir\file.txt'
 * ```
 *
 * Note: The percent-encoded characters of a quoted value are NOT decoded.
 *
 * @link https://httpwg.org/specs/rfc9110.html#quoted.strings
 *
 * @api
 */
final readonly class Rfc9110ParameterizedHeaderFactory extends ParameterizedHeaderFactoryBase
{
    protected function tryFindClosingQuote(string $header, int $offset): ?int
    {
        $offset += \strcspn($header, '"\\', $offset);

        while (\substr($header, $offset, 1) === '\\') {
            // The escaped character is not the closing quote
            $offset += 2;
            $offset += \strcspn($header, '"\\', \min($offset, \strlen($header)));
        }

        if ($offset >= \strlen($header)) {
            return null;
        }

        return $offset;
    }

    protected function decode(string $value): string
    {
        $result = '';
        $offset = 0;

        while ($offset < \strlen($value)) {
            $length = \strcspn($value, '\\', $offset);

            $result .= \substr($value, $offset, $length) . \substr($value, $offset + $length + 1, 1);

            $offset += $length + 2;
        }

        return $result;
    }
}
