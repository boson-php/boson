<?php

declare(strict_types=1);

namespace Boson\Component\Http\Internal\Validation;

/**
 * Note: A valid value cannot break the line it is written to,
 *       which prevents the header injection.
 *
 * @link https://httpwg.org/specs/rfc9110.html#fields.values
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 */
final readonly class Rfc9110FieldValueRule
{
    private const string PATTERN = '/^[ \t\x21-\x7E\x80-\xFF]*$/D';

    public static function isValid(string $value): bool
    {
        return \preg_match(self::PATTERN, $value) === 1;
    }
}
