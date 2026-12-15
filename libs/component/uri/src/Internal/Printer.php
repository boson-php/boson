<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Internal;

/**
 * Shared implementation of the printers, which percent-encodes
 * the (decoded) values.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Uri
 */
abstract readonly class Printer
{
    /**
     * Percent-encodes the value, except the unreserved characters
     * and the given ones.
     *
     * ```
     * self::encode('a b/c', ['/']); // "a%20b/c"
     * self::encode('a b/c');        // "a%20b%2Fc"
     * ```
     *
     * @param list<non-empty-string> $except
     */
    final protected static function encode(string $value, array $except = []): string
    {
        $decode = [];

        foreach ($except as $char) {
            $decode[\rawurlencode($char)] = $char;
        }

        return \strtr(\rawurlencode($value), $decode);
    }
}
