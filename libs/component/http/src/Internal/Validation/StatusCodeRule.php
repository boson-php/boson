<?php

declare(strict_types=1);

namespace Boson\Component\Http\Internal\Validation;

/**
 * @link https://httpwg.org/specs/rfc9110.html#status.codes
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 */
final readonly class StatusCodeRule
{
    /**
     * @phpstan-assert-if-true int<100, 999> $code
     */
    public static function isValid(int $code): bool
    {
        return $code >= 100 && $code <= 999;
    }
}
