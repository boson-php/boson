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

    /**
     * The slash inside a segment is ALWAYS encoded, so the leading and the
     * trailing slashes of the string are the leading and the trailing
     * empty segments (and the slash of an absolute path).
     */
    public string $relative {
        get => \trim($this->toString(), '/');
    }

    /**
     * Creates the path from the list of (decoded) segments.
     *
     * An empty segment means an empty part between two slashes, so the
     * root path is a single empty segment, and the trailing slash is
     * an empty last segment.
     *
     * ```
     * echo new Path([''], true);         // "/"
     * echo new Path(['users', ''], true); // "/users/"
     * echo new Path(['a', '', 'b']);     // "a//b"
     * ```
     *
     * An absolute path must contain at least one segment, and a rootless
     * path cannot start with an empty segment (since it would be the
     * absolute one).
     *
     * ```
     * new Path([], true); // InvalidPathException
     * new Path(['', 'a']); // InvalidPathException
     * ```
     *
     * The printer defines the string representation, by default the
     * segments are encoded with the minimal percent-encoding.
     *
     * ```
     * echo new Path(['a@b', 'c d'], true); // "/a@b/c%20d"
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
     * Returns a path instance from another implementation
     * of the {@see PathInterface}.
     *
     * The instance of this class is returned as is.
     *
     * ```
     * $path = Path::from($otherPath);
     *
     * assert($path instanceof Path);
     * assert($path->equals($otherPath));
     * ```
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
     * ```
     * $path = new Path(['a', 'b'], true)->withPrinter(new class implements PathPrinterInterface {
     *     public function print(PathInterface $path): string
     *     {
     *         return \implode(' > ', \iterator_to_array($path, false));
     *     }
     * });
     *
     * echo $path; // "a > b"
     * ```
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
     * $path = new Path(['users'], true);
     *
     * assert(isset($path[0]) === true);
     * assert(isset($path[1]) === false);
     * assert(isset($path['users']) === false);
     * ```
     */
    public function offsetExists(mixed $offset): bool
    {
        return \is_int($offset) && isset($this->segments[$offset]);
    }

    /**
     * Returns the (decoded) segment at the given index, or {@see null}
     * in case of the segment is missing. The same as {@see at()}.
     *
     * ```
     * $path = new Path(['users'], true);
     *
     * assert($path[0] === 'users');
     * assert($path[1] === null);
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
     * is NOT compared, since it defines the representation only.
     *
     * The segments are compared instead of the string representation,
     * since another implementation may encode them differently
     * (e.g. "%2f" instead of "%2F").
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
     * Returns the (encoded) string representation of the path, defined
     * by the printer.
     *
     * ```
     * assert(new Path(['users', 'hello world'], true)->toString() === '/users/hello%20world');
     * assert(new Path(['a/b'])->toString() === 'a%2Fb');
     * ```
     */
    public function toString(): string
    {
        return $this->printer->print($this);
    }

    /**
     * Returns the (encoded) string representation of the path
     * for the {@see \json_encode()}.
     *
     * ```
     * echo json_encode(new Path(['users', '42'], true)); // "\/users\/42"
     * ```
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
