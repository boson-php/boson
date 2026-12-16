<?php

declare(strict_types=1);

namespace Boson\Component\Http\Internal\Validation;

/**
 * @link https://httpwg.org/specs/rfc9110.html#field.upgrade
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 */
final readonly class ProtocolNameRule
{
    /**
     * Returns {@see true} in case of the name is a non-empty token.
     *
     * @phpstan-assert-if-true =non-empty-string $name
     */
    public static function isValid(string $name): bool
    {
        return Rfc9110TokenRule::isValid($name);
    }
}
