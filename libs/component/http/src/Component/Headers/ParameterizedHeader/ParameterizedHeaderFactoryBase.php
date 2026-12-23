<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Headers\ParameterizedHeader;

use Boson\Component\Http\Component\Headers\ParameterizedHeader;

/**
 * Note: The first one of the parameters with the same name is used.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 *
 * @phpstan-sealed Rfc9110ParameterizedHeaderFactory|WhatWgParameterizedHeaderFactory
 */
abstract readonly class ParameterizedHeaderFactoryBase implements ParameterizedHeaderFactoryInterface
{
    final public function createHeaderFromString(\Stringable|string $header): ParameterizedHeader
    {
        $header = (string) $header;

        $offset = \strcspn($header, ';');

        $value = \trim(\substr($header, 0, $offset));
        $parameters = [];

        while ($offset < \strlen($header)) {
            $end = $offset + 1 + \strcspn($header, '=;', $offset + 1);
            $name = \strtolower(\trim(\substr($header, $offset + 1, $end - $offset - 1)));

            $offset = $end;

            if (\substr($header, $offset, 1) !== '=') {
                continue;
            }

            $start = $offset + 1 + \strspn($header, " \t", $offset + 1);

            if (\substr($header, $start, 1) !== '"') {
                $offset = $start + \strcspn($header, ';', $start);

                $parameters[$name] ??= \rtrim(\substr($header, $start, $offset - $start));

                continue;
            }

            $close = $this->tryFindClosingQuote($header, $start + 1);

            // The quoted value is not closed, so the rest
            // of the header is not a parameter
            if ($close === null) {
                break;
            }

            $parameters[$name] ??= $this->decode(\substr($header, $start + 1, $close - $start - 1));

            $offset = $close + \strcspn($header, ';', $close);
        }

        unset($parameters['']);

        return new ParameterizedHeader($value, $parameters);
    }

    /**
     * Returns the offset of the quote that closes the quoted value, or
     * {@see null} in case of the value is not closed.
     *
     * @param int<0, max> $offset the offset of the first character
     *        after the opening quote
     *
     * @return int<0, max>|null
     */
    abstract protected function tryFindClosingQuote(string $header, int $offset): ?int;

    abstract protected function decode(string $value): string;
}
