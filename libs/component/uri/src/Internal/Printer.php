<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Internal;

/**
 * Shared implementation of the printers: Percent-encodes the characters
 * of a (decoded) value which are NOT allowed in the printed component.
 *
 * The allowed characters are defined by the printer, since they depend
 * on the component and on the notation of the printer.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Uri
 */
abstract readonly class Printer
{
    /**
     * Percent-encodes the value by the {@see \rawurlencode()}, except the
     * given characters, which are kept as is.
     *
     * ```
     * self::encode('a b/c', ['/']); // "a%20b/c"
     * self::encode('a b/c');        // "a%20b%2Fc"
     * ```
     *
     * Note: The letters, the digits and the "-", ".", "_" and "~" are
     *       NEVER encoded, since they are unreserved by the RFC 3986.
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
