<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\StatusCode;

use Boson\Component\Http\Exception\InvalidStatusCodeException;
use Boson\Component\Http\Internal\Validation\ReasonPhraseRule;
use Boson\Component\Http\Internal\Validation\StatusCodeRule;
use Boson\Contracts\Http\Component\StatusCodeInterface;

/**
 * @phpstan-require-implements StatusCodeInterface
 *
 * @internal this is an internal library trait, please do not use it in your code
 * @psalm-internal Boson\Component\Http\Component
 */
trait StatusCodeImpl
{
    /**
     * @var int<100, 999>
     */
    public readonly int $code;

    /**
     * @link https://httpwg.org/specs/rfc9110.html#status.codes
     *
     * @phpstan-assert int<100, 999> $code
     *
     * @throws InvalidStatusCodeException in case of the code is not
     *         a three-digit integer
     */
    private static function assertValidCode(int $code): void
    {
        if (StatusCodeRule::isValid($code)) {
            return;
        }

        throw InvalidStatusCodeException::becauseStatusCodeIsOutOfRange($code);
    }

    /**
     * @throws InvalidStatusCodeException in case of the reason phrase
     *         contains the prohibited characters (like the line break)
     */
    private static function assertValidReason(int $code, ?string $reason): void
    {
        if ($reason === null || ReasonPhraseRule::isValid($reason)) {
            return;
        }

        // The line break in the status line allows to inject a header
        throw InvalidStatusCodeException::becauseReasonPhraseIsInvalid($code);
    }

    /**
     * @return int<100, 999>
     */
    public function toInteger(): int
    {
        return $this->code;
    }

    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof StatusCodeInterface
                && $other->code === $this->code);
    }
}
