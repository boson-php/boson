<?php

declare(strict_types=1);

namespace Boson\Component\Http\Internal\Validation;

/**
 * @link https://httpwg.org/specs/rfc9110.html#fields.values
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 */
final readonly class HeaderValueRule
{
    public static function isValid(string $value): bool
    {
        return Rfc9110FieldValueRule::isValid($value);
    }
}
