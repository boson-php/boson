<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Component\Path\PathPrinterInterface;
use Boson\Component\Uri\Component\Path\Rfc3986PathPrinter;
use Boson\Component\Uri\Exception\InvalidPathException;
use Boson\Contracts\Uri\Component\PathInterface;

/**
 * Implementation of the path component of the URI.
 *
 * ```
 * echo new Path(['users', '42'], true); // "/users/42"
 * echo new Path(['users', '42']);       // "users/42"
 * echo new Path([''], true);            // "/"
 * echo new Path();                      // ""
 * ```
 *
 * @template-implements \IteratorAggregate<int<0, max>, string>
 */
final class Path implements
    PathInterface,
    \IteratorAggregate,
    \JsonSerializable
{
    public bool $isEmpty {
        get => $this->segments === [];
    }

    public string $absolute {
        get => '/' . $this->relative;
    }

    public string $relative {
        get => \trim($this->toString(), '/');
    }

    /**
     * Creates the path from the list of (decoded) segments, where an
     * empty segment is an empty part between two slashes.
     *
     * ```
     * echo new Path([''], true);          // "/"
     * echo new Path(['users', ''], true); // "/users/"
     * ```
     *
     * @throws InvalidPathException in case of the segments are not a list
     *         of strings, an absolute path has no segments or a rootless
     *         path starts with an empty segment
     */
    public function __construct(
        /**
         * The list of (decoded) segments of the path.
         *
         * @var list<string>
         */
        private readonly array $segments = [],
        public readonly bool $isAbsolute = false,
        private readonly PathPrinterInterface $printer = new Rfc3986PathPrinter(),
    ) {
        // The "list<string>" type is NOT checked by PHP itself, while
        // the wrong one breaks the indexes and the encoding of the path
        if (!\array_is_list($segments)) {
            throw InvalidPathException::becauseSegmentsAreNotList();
        }

        foreach ($segments as $index => $segment) {
            if (!\is_string($segment)) {
                throw InvalidPathException::becauseSegmentIsNotString($index, $segment);
            }
        }

        if ($isAbsolute && $segments === []) {
            throw InvalidPathException::becauseAbsolutePathHasNoSegments();
        }

        if (!$isAbsolute && $segments !== [] && $segments[0] === '') {
            throw InvalidPathException::becauseRootlessPathStartsWithEmptySegment();
        }
    }

    /**
     * Creates the path from another implementation of the
     * {@see PathInterface}. An instance of this class is returned as is.
     *
     * @api
     */
    public static function from(PathInterface $path): self
    {
        if ($path instanceof self) {
            return $path;
        }

        return new self(\iterator_to_array($path, false), $path->isAbsolute);
    }

    /**
     * Returns a copy of the path with the given printer.
     *
     * @api
     */
    public function withPrinter(PathPrinterInterface $printer): self
    {
        return clone($this, ['printer' => $printer]);
    }

    public function at(int $index): ?string
    {
        return $this->segments[$index] ?? null;
    }

    public function contains(string $segment): bool
    {
        return \in_array($segment, $this->segments, true);
    }

    /**
     * Checks whether the segment at the given index exists.
     *
     * ```
     * assert(isset($path[0]) === true);
     * ```
     */
    public function offsetExists(mixed $offset): bool
    {
        return \is_int($offset) && isset($this->segments[$offset]);
    }

    /**
     * The same as {@see at()}.
     *
     * ```
     * assert($path[0] === 'users');
     * ```
     */
    public function offsetGet(mixed $offset): ?string
    {
        if (!\is_int($offset)) {
            return null;
        }

        return $this->segments[$offset] ?? null;
    }

    /**
     * The path is immutable, so the segment cannot be changed.
     *
     * ```
     * $path[0] = 'users'; // BadMethodCallException
     * ```
     */
    #[\Deprecated('Data mutation in an immutable context is not allowed')]
    public function offsetSet(mixed $offset, mixed $value): never
    {
        throw new \BadMethodCallException('Cannot modify value of immutable path ' . self::class);
    }

    /**
     * The path is immutable, so the segment cannot be removed.
     *
     * ```
     * unset($path[0]); // BadMethodCallException
     * ```
     */
    #[\Deprecated('Data mutation in an immutable context is not allowed')]
    public function offsetUnset(mixed $offset): never
    {
        throw new \BadMethodCallException('Cannot remove value of immutable path ' . self::class);
    }

    /**
     * Returns an iterator over the (decoded) segments.
     *
     * ```
     * foreach (new Path(['users', '42'], true) as $index => $segment) {
     *     echo "$index: $segment"; // "0: users", "1: 42"
     * }
     * ```
     */
    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->segments);
    }

    public function count(): int
    {
        return \count($this->segments);
    }

    /**
     * Checks whether the given value is a path with the same
     * absoluteness and the same (decoded) segments. The printer
     * is NOT compared.
     *
     * ```
     * $path = new Path(['users'], true);
     *
     * assert($path->equals(new Path(['users'], true)) === true);
     * assert($path->equals(new Path(['users'])) === false);
     * assert($path->equals('/users') === false);
     * ```
     */
    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof PathInterface
                && $other->isAbsolute === $this->isAbsolute
                && \count($other) === \count($this->segments)
                && \iterator_to_array($other, false) === $this->segments);
    }

    /**
     * Returns the (encoded) string defined by the printer.
     *
     * ```
     * assert(new Path(['users', 'a b'], true)->toString() === '/users/a%20b');
     * ```
     */
    public function toString(): string
    {
        return $this->printer->print($this);
    }

    /**
     * The same as {@see toString()}.
     */
    public function jsonSerialize(): string
    {
        return $this->toString();
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
