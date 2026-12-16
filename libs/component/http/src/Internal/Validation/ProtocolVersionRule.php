<?php

declare(strict_types=1);

namespace Boson\Component\Http\Internal\Validation;

/**
 * @link https://httpwg.org/specs/rfc9110.html#field.upgrade
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 */
final readonly class ProtocolVersionRule
{
    /**
     * Returns {@see true} in case of the version is a non-empty token.
     *
     * @phpstan-assert-if-true =non-empty-string $version
     */
    public static function isValid(string $version): bool
    {
        return Rfc9110TokenRule::isValid($version);
    }
}
