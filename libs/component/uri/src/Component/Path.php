<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Exception\InvalidPathException;
use Boson\Component\Uri\Internal\PercentEncoder;
use Boson\Contracts\Uri\Component\PathInterface;

/**
 * Implementation of the path component of the URI.
 *
 * The path is a list of (decoded) segments, which is either absolute
 * (starts with a slash) or rootless.
 *
 * ```
 * echo new Path(['users', '42'], true); // "/users/42"
 * echo new Path(['users', '42']);       // "users/42"
 * echo new Path([''], true);            // "/"
 * echo new Path();                      // ""
 * ```
 *
 * The segments are provided decoded, while the string representation
 * is encoded.
 *
 * ```
 * $path = new Path(['hello world'], true);
 *
 * assert($path->at(0) === 'hello world');
 * assert((string) $path === '/hello%20world');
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

    /**
     * Gets the (encoded) path, which ALWAYS starts with a single slash
     * and never ends with a slash, e.g. for the routing.
     *
     * ```
     * | path    | absolute |
     * |---------|----------|
     * |         | /        |
     * | /       | /        |
     * | /a/b/   | /a/b     |
     * | /a/b//  | /a/b     |
     * | //a/b   | /a/b     |
     * | /a//b   | /a//b    |
     * | a/b     | /a/b     |
     * ```
     *
     * The leading empty segments are ignored too, since the "//a" is NOT
     * a path when used as a URI reference (e.g. in the "Location" header),
     * but the "a" authority (an open redirect, see the CVE-2018-14574).
     *
     * @link https://nvd.nist.gov/vuln/detail/CVE-2018-14574
     */
    public string $absolute {
        get => '/' . $this->relative;
    }

    /**
     * Gets the (encoded) path, which never starts and never ends with
     * a slash, i.e. the leading and the trailing empty segments are
     * ignored. The empty segments between others are kept, since
     * the "/users//edit" (an empty user ID) and "/users/edit" are
     * different paths.
     *
     * ```
     * | path    | relative |
     * |---------|----------|
     * |         |          |
     * | /       |          |
     * | /a/b/   | a/b      |
     * | //a/b   | a/b      |
     * | /a//b   | a//b     |
     * ```
     */
    public string $relative {
        get {
            $first = 0;
            $last = \count($this->segments) - 1;

            while ($first <= $last && $this->segments[$first] === '') {
                ++$first;
            }

            while ($last >= $first && $this->segments[$last] === '') {
                --$last;
            }

            return self::encode(\array_slice($this->segments, $first, $last - $first + 1));
        }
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
     * Returns the (decoded) segment at the given index, or {@see null}
     * in case of the segment is missing.
     *
     * ```
     * $path = new Path(['users', 'hello world'], true);
     *
     * assert($path->at(0) === 'users');
     * assert($path->at(1) === 'hello world');
     * assert($path->at(2) === null);
     * ```
     */
    public function at(int $index): ?string
    {
        return $this->segments[$index] ?? null;
    }

    /**
     * Checks whether the path contains the given (decoded) segment.
     *
     * ```
     * $path = new Path(['users', 'hello world'], true);
     *
     * assert($path->contains('hello world') === true);
     * assert($path->contains('hello%20world') === false);
     * ```
     */
    public function contains(string $segment): bool
    {
        return \in_array($segment, $this->segments, true);
    }

    /**
     * @param list<string> $segments
     */
    private static function encode(array $segments): string
    {
        return \implode('/', \array_map(PercentEncoder::pathSegment(...), $segments));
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
        return \is_int($offset) ? $this->segments[$offset] ?? null : null;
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

    /**
     * Returns the number of segments.
     *
     * ```
     * assert(count(new Path(['users', '42'], true)) === 2);
     * assert(count(new Path([''], true)) === 1);
     * assert(count(new Path()) === 0);
     * ```
     *
     * @return int<0, max>
     */
    public function count(): int
    {
        return \count($this->segments);
    }

    /**
     * Checks whether the given value is a path with the same
     * absoluteness and the same (decoded) segments.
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
     * Returns the (encoded) string representation of the path.
     *
     * ```
     * assert(new Path(['users', 'hello world'], true)->toString() === '/users/hello%20world');
     * assert(new Path(['a/b'])->toString() === 'a%2Fb');
     * ```
     */
    public function toString(): string
    {
        $path = self::encode($this->segments);

        return $this->isAbsolute ? '/' . $path : $path;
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
