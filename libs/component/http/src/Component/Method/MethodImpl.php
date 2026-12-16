<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Method;

use Boson\Component\Http\Exception\InvalidMethodException;
use Boson\Component\Http\Internal\Validation\MethodNameRule;
use Boson\Contracts\Http\Component\MethodInterface;

/**
 * @phpstan-require-implements MethodInterface
 *
 * @internal this is an internal library trait, please do not use it in your code
 * @psalm-internal Boson\Component\Http\Component
 */
trait MethodImpl
{
    /**
     * @link https://www.iana.org/assignments/http-methods/http-methods.xhtml
     *
     * @var non-empty-uppercase-string
     */
    public readonly string $name;

    public readonly ?bool $isIdempotent;

    public readonly ?bool $isSafe;

    /**
     * @return non-empty-uppercase-string
     * @throws InvalidMethodException in case of the name is not a token
     */
    private static function normalizeName(string $name): string
    {
        if ($name === '') {
            throw InvalidMethodException::becauseMethodIsEmpty();
        }

        if (!MethodNameRule::isValid($name)) {
            throw InvalidMethodException::becauseMethodIsInvalid($name);
        }

        return \strtoupper($name);
    }

    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof MethodInterface
                && $other->name === $this->name);
    }

    public function toString(): string
    {
        return $this->name;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
