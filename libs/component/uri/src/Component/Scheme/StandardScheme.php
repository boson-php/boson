<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Scheme;

use Boson\Component\Uri\Component\Scheme;
use Boson\Contracts\Uri\Component\SchemeInterface;

/**
 * A built-in (standard) scheme, available through the {@see Scheme} constants.
 *
 * ```
 * $scheme = Scheme::Data;
 *
 * assert($scheme instanceof StandardScheme);
 * assert((string) $scheme === 'data');
 * ```
 *
 * Note: To check whether a scheme is a built-in one, use the
 *       {@see Scheme::isBuiltin()} method instead of this type, since
 *       the constructor is public due to the PHP limitations.
 *
 * @api
 *
 * @phpstan-sealed NetworkStandardScheme
 */
readonly class StandardScheme implements
    SchemeInterface,
    \JsonSerializable
{
    /**
     * Gets the (lowercase) name of the scheme.
     *
     * ```
     * assert(Scheme::Data->name === 'data');
     * ```
     *
     * @var non-empty-lowercase-string
     */
    public string $name;

    /**
     * @param non-empty-string $name
     *
     * @internal the set of the built-in schemes is defined by the library,
     *           use {@see Scheme::from()} or the {@see Scheme} constants instead
     */
    public function __construct(string $name)
    {
        $this->name = \strtolower($name);
    }

    /**
     * Checks whether the given value is a scheme with the same name.
     *
     * A scheme of another type with the same name is equal too.
     *
     * ```
     * assert(Scheme::Https->equals(Scheme::Https) === true);
     * assert(Scheme::Https->equals(Scheme::from('HTTPS')) === true);
     * assert(Scheme::Https->equals(Scheme::Http) === false);
     * assert(Scheme::Https->equals('https') === false);
     * ```
     */
    final public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof SchemeInterface
                && $other->name === $this->name);
    }

    /**
     * Returns the (lowercase) name of the scheme.
     *
     * ```
     * assert(Scheme::Https->toString() === 'https');
     * ```
     *
     * @return non-empty-lowercase-string
     */
    final public function toString(): string
    {
        return $this->name;
    }

    /**
     * Returns the (encoded) string representation of the scheme
     * for the {@see \json_encode()}.
     *
     * ```
     * echo json_encode(Scheme::Https); // "https"
     * ```
     */
    final public function jsonSerialize(): string
    {
        return $this->toString();
    }

    final public function __toString(): string
    {
        return $this->name;
    }
}
