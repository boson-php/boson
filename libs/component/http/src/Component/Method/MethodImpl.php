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

    /**
     * @return non-empty-uppercase-string
     * @throws InvalidMethodException in case of the name is not a token
     */
    private static function normalizeNameOrFail(string $name): string
    {
        if (MethodNameRule::isValid($name)) {
            return \strtoupper($name);
        }

        if ($name === '') {
            throw InvalidMethodException::becauseMethodIsEmpty();
        }

        throw InvalidMethodException::becauseMethodIsInvalid($name);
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
