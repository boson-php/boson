<?php

declare(strict_types=1);

namespace Boson\Component\Http\Internal\Validation;

/**
 * Note: A valid phrase cannot break the status line it is written to,
 *       which prevents the header injection.
 *
 * @link https://httpwg.org/specs/rfc9110.html#status.codes
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 */
final readonly class ReasonPhraseRule
{
    public static function isValid(string $reason): bool
    {
        return Rfc9110FieldValueRule::isValid($reason);
    }
}
