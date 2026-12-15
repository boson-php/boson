<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component;

/**
 * Checks the strings against the syntax rules shared by
 * the components of an HTTP message.
 *
 * @link https://httpwg.org/specs/rfc9110.html#collected.abnf
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 */
final readonly class Rfc9110Syntax
{
    /**
     * @link https://httpwg.org/specs/rfc9110.html#tokens
     */
    private const string PATTERN_TOKEN = '/^[!#$%&\'*+.^_`|~0-9A-Za-z-]+$/D';

    /**
     * @link https://httpwg.org/specs/rfc9110.html#fields.values
     */
    private const string PATTERN_FIELD_VALUE = '/^[ \t\x21-\x7E\x80-\xFF]*$/D';

    /**
     * Returns {@see true} in case of the value is a non-empty token,
     * like a header name or a method name.
     */
    public static function isToken(string $value): bool
    {
        return \preg_match(self::PATTERN_TOKEN, $value) === 1;
    }

    /**
     * Returns {@see true} in case of the value contains only the characters
     * allowed in a header value or in a reason phrase.
     *
     * Note: Such a value cannot break the line it is written to,
     *       which prevents the header injection.
     */
    public static function isFieldValue(string $value): bool
    {
        return \preg_match(self::PATTERN_FIELD_VALUE, $value) === 1;
    }
}
