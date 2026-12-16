<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Protocol;

use Boson\Component\Http\Exception\InvalidProtocolException;
use Boson\Component\Http\Internal\Validation\ProtocolNameRule;
use Boson\Component\Http\Internal\Validation\ProtocolVersionRule;
use Boson\Contracts\Http\Component\ProtocolInterface;

/**
 * @phpstan-require-implements ProtocolInterface
 *
 * @internal this is an internal library trait, please do not use it in your code
 * @psalm-internal Boson\Component\Http\Component
 */
trait ProtocolImpl
{
    /**
     * @link https://www.iana.org/assignments/http-upgrade-tokens/http-upgrade-tokens.xhtml
     *
     * @var non-empty-string
     */
    public readonly string $name;

    /**
     * @phpstan-assert non-empty-string $name
     *
     * @throws InvalidProtocolException in case of the name is not a token
     */
    private static function assertValidName(string $name): void
    {
        if (ProtocolNameRule::isValid($name)) {
            return;
        }

        if ($name === '') {
            throw InvalidProtocolException::becauseProtocolNameIsEmpty();
        }

        throw InvalidProtocolException::becauseProtocolNameIsInvalid($name);
    }

    /**
     * @phpstan-assert non-empty-string|null $version
     *
     * @throws InvalidProtocolException in case of the version is not a token
     */
    private static function assertValidVersion(?string $version): void
    {
        if ($version === null || ProtocolVersionRule::isValid($version)) {
            return;
        }

        if ($version === '') {
            throw InvalidProtocolException::becauseProtocolVersionIsEmpty();
        }

        throw InvalidProtocolException::becauseProtocolVersionIsInvalid($version);
    }

    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof ProtocolInterface
                && $other->version === $this->version
                && \strcasecmp($other->name, $this->name) === 0);
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
