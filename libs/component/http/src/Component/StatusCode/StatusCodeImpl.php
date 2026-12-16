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

    public readonly ?string $reason;

    /**
     * The {@see null} category is outside the classes
     * defined by the RFC 9110 (6xx-9xx).
     */
    public readonly ?StatusCodeCategory $category;

    /**
     * @link https://httpwg.org/specs/rfc9110.html#status.codes
     *
     * @return int<100, 999>
     * @throws InvalidStatusCodeException in case of the code is not
     *         a three-digit integer
     */
    private static function assertCode(int $code): int
    {
        if (!StatusCodeRule::isValid($code)) {
            throw InvalidStatusCodeException::becauseStatusCodeIsOutOfRange($code);
        }

        return $code;
    }

    /**
     * @throws InvalidStatusCodeException in case of the reason phrase
     *         contains the prohibited characters (like the line break)
     */
    private static function assertReason(int $code, ?string $reason): ?string
    {
        // The line break in the status line allows to inject a header
        if ($reason !== null && !ReasonPhraseRule::isValid($reason)) {
            throw InvalidStatusCodeException::becauseReasonPhraseIsInvalid($code);
        }

        return $reason;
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

    /**
     * Returns the status line part (like "404 Not Found").
     */
    public function __toString(): string
    {
        if ($this->reason === null || $this->reason === '') {
            return (string) $this->code;
        }

        return \sprintf('%d %s', $this->code, $this->reason);
    }
}
