<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Exception\InvalidUriComponentException;
use Boson\Contracts\Uri\Component\PathInterface;

/**
 * @template-implements \IteratorAggregate<int<0, max>, string>
 */
final class Path implements PathInterface, \IteratorAggregate
{
    public bool $isEmpty {
        get => $this->segments === [];
    }

    public string $absolute {
        get => '/' . $this->relative;
    }

    public string $relative {
        get {
            $segments = $this->segments;

            // The trailing slash (an empty last segment) is ignored
            if ($segments !== [] && $segments[\array_key_last($segments)] === '') {
                \array_pop($segments);
            }

            return self::encode($segments);
        }
    }

    /**
     * @throws InvalidUriComponentException in case of an absolute path has
     *         no segments or a rootless path starts with an empty segment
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
        if ($isAbsolute && $segments === []) {
            throw InvalidUriComponentException::becauseAbsolutePathHasNoSegments();
        }

        if (!$isAbsolute && $segments !== [] && $segments[0] === '') {
            throw InvalidUriComponentException::becauseRootlessPathStartsWithEmptySegment();
        }
    }

    /**
     * Returns a path instance from another one.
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

    public function at(int $index): ?string
    {
        return $this->segments[$index] ?? null;
    }

    public function contains(string $segment): bool
    {
        return \in_array($segment, $this->segments, true);
    }

    /**
     * @param list<string> $segments
     */
    private static function encode(array $segments): string
    {
        return \implode('/', \array_map(\rawurlencode(...), $segments));
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->segments[$offset]);
    }

    public function offsetGet(mixed $offset): ?string
    {
        return $this->segments[$offset] ?? null;
    }

    #[\Deprecated('Data mutation in an immutable context is not allowed')]
    public function offsetSet(mixed $offset, mixed $value): never
    {
        throw new \BadMethodCallException('Cannot modify value of immutable path ' . self::class);
    }

    #[\Deprecated('Data mutation in an immutable context is not allowed')]
    public function offsetUnset(mixed $offset): never
    {
        throw new \BadMethodCallException('Cannot remove value of immutable path ' . self::class);
    }

    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->segments);
    }

    /**
     * @return int<0, max>
     */
    public function count(): int
    {
        return \count($this->segments);
    }

    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof PathInterface
                && $other->isAbsolute === $this->isAbsolute
                && $other->toString() === $this->toString());
    }

    public function toString(): string
    {
        $path = self::encode($this->segments);

        return $this->isAbsolute ? '/' . $path : $path;
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
