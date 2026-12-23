<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Headers\ParameterizedHeader;

/**
 * Creates the header the way a browser writes it into
 * the parts of a submitted form.
 *
 * ```
 * $header = new WhatWgParameterizedHeaderFactory()
 *     ->createHeaderFromString('form-data; name="a%22b"; filename="C:\dir\file.txt"');
 *
 * echo $header->parameters['name'];     // 'a"b'
 * echo $header->parameters['filename']; // 'C:\dir\file.txt'
 * ```
 *
 * Note: The backslash inside a quoted value is NOT an escape character,
 *       while the quote and the line breaks are percent-encoded.
 *
 * @link https://html.spec.whatwg.org/multipage/form-control-infrastructure.html#multipart-form-data
 *
 * @api
 */
final readonly class WhatWgParameterizedHeaderFactory extends ParameterizedHeaderFactoryBase
{
    /**
     * @var array<non-empty-string, non-empty-string>
     */
    private const array ENCODED_CHARACTERS = [
        '%22' => '"',
        '%0A' => "\n",
        '%0D' => "\r",
    ];

    protected function tryFindClosingQuote(string $header, int $offset): ?int
    {
        $close = \strpos($header, '"', $offset);

        if ($close === false) {
            return null;
        }

        return $close;
    }

    protected function decode(string $value): string
    {
        return \strtr($value, self::ENCODED_CHARACTERS);
    }
}
