<?php

declare(strict_types=1);

namespace Boson\Component\Http\Internal\Validation;

/**
 * @link https://httpwg.org/specs/rfc9110.html#tokens
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 */
final readonly class Rfc9110TokenRule
{
    private const string PATTERN = '/^[!#$%&\'*+.^_`|~0-9A-Za-z-]+$/D';

    /**
     * @phpstan-assert-if-true =non-empty-string $value
     */
    public static function isValid(string $value): bool
    {
        return \preg_match(self::PATTERN, $value) === 1;
    }
}
